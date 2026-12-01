<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\ActiveEffect;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\ItemUse;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ItemUseService
{
    public function __construct(
        private readonly AutoCareService $autoCare,
        private readonly TreePlantingService $planting,
    ) {}

    /**
     * Consume una unidad del inventario y aplica el ítem.
     *
     *  - Acelerador / Riego automático: crean un efecto con vencimiento sobre el árbol elegido.
     *  - Semilla especial: planta un árbol nuevo del tipo de semilla del ítem.
     *
     * Nada se consume si alguna validación falla (la transacción se revierte).
     * Un mismo efecto no puede estar vigente dos veces en el mismo árbol.
     *
     * @return array{use: ItemUse, tree: ?Tree, effect: ?ActiveEffect, quantity: int, replayed: bool}
     *
     * @throws BusinessRuleException
     */
    public function use(User $user, Item $item, ?Tree $tree, ?string $idempotencyKey): array
    {
        return DB::transaction(function () use ($user, $item, $tree, $idempotencyKey) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($idempotencyKey !== null) {
                $previous = ItemUse::query()
                    ->where('user_id', $user->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($previous !== null) {
                    if ($previous->item_id !== $item->id) {
                        throw BusinessRuleException::idempotencyKeyReused();
                    }

                    return [
                        'use' => $previous,
                        'tree' => $previous->tree_id === null ? null : Tree::with('seedType')->find($previous->tree_id),
                        'effect' => $previous->active_effect_id === null ? null : ActiveEffect::with('item')->find($previous->active_effect_id),
                        'quantity' => $this->quantityOf($user, $item),
                        'replayed' => true,
                    ];
                }
            }

            $inventory = Inventory::query()
                ->where('user_id', $user->id)
                ->where('item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if ($inventory === null || $inventory->quantity < 1) {
                throw BusinessRuleException::itemNotInInventory($item);
            }

            if ($item->effect_type === Item::SPECIAL_SEED) {
                $target = $this->planting->plant($user, $item->seedType);
                $effect = null;
            } else {
                [$target, $effect] = $this->applyEffect($user, $item, $tree);
            }

            $inventory->decrement('quantity');

            $use = ItemUse::query()->create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'tree_id' => $target->id,
                'active_effect_id' => $effect?->id,
                'idempotency_key' => $idempotencyKey,
            ]);

            return [
                'use' => $use,
                'tree' => $target->refresh()->load('seedType'),
                'effect' => $effect?->load('item'),
                'quantity' => $inventory->quantity,
                'replayed' => false,
            ];
        });
    }

    /**
     * @return array{0: Tree, 1: ActiveEffect}
     */
    private function applyEffect(User $user, Item $item, ?Tree $tree): array
    {
        if ($tree === null) {
            throw BusinessRuleException::treeRequired();
        }

        $tree = Tree::query()
            ->with('seedType')
            ->lockForUpdate()
            ->findOrFail($tree->id);

        // Se actualiza el árbol con el riego automático que ya debió ocurrir.
        $this->autoCare->catchUp($tree);

        if ($tree->estado !== Tree::ACTIVE) {
            throw BusinessRuleException::treeNotActive($tree->estado);
        }

        // Estrategia contra efectos duplicados: con el árbol bloqueado, se busca
        // un efecto vigente del mismo tipo y, si existe, se rechaza.
        $existing = ActiveEffect::query()
            ->live()
            ->where('tree_id', $tree->id)
            ->whereHas('item', fn (Builder $q) => $q->where('effect_type', $item->effect_type))
            ->first();

        if ($existing !== null) {
            throw BusinessRuleException::effectAlreadyActive($item, $existing->expires_at);
        }

        $now = now();

        $effect = new ActiveEffect([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'tree_id' => $tree->id,
            'expires_at' => $now->copy()->addMinutes(max(1, (int) $item->duration_minutes)),
        ]);
        $effect->created_at = $now;
        $effect->save();

        // El riego automático cuida de inmediato si el árbol ya puede recibir cuidado.
        if ($item->effect_type === Item::AUTO_WATER) {
            $this->autoCare->catchUp($tree);
        }

        return [$tree, $effect];
    }

    private function quantityOf(User $user, Item $item): int
    {
        return (int) Inventory::query()
            ->where('user_id', $user->id)
            ->where('item_id', $item->id)
            ->value('quantity');
    }
}
