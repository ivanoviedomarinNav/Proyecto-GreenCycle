<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ShopService
{
    /**
     * Compra un ítem. El precio sale del catálogo y la compra es atómica:
     * descuento de monedas, aumento del inventario y registro de la compra
     * ocurren juntos o no ocurren.
     *
     * Idempotencia: con una llave (`Idempotency-Key`), repetir la misma
     * solicitud devuelve la compra original sin cobrar de nuevo.
     *
     * @return array{purchase: Purchase, coins: int, quantity: int, replayed: bool}
     *
     * @throws BusinessRuleException
     */
    public function purchase(User $user, Item $item, ?string $idempotencyKey): array
    {
        return DB::transaction(function () use ($user, $item, $idempotencyKey) {
            // El bloqueo de la fila del usuario serializa compras simultáneas.
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($idempotencyKey !== null) {
                $previous = Purchase::query()
                    ->where('user_id', $user->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($previous !== null) {
                    if ($previous->item_id !== $item->id) {
                        throw BusinessRuleException::idempotencyKeyReused();
                    }

                    return [
                        'purchase' => $previous,
                        'coins' => $user->coins,
                        'quantity' => $this->quantityOf($user, $item),
                        'replayed' => true,
                    ];
                }
            }

            if ($user->coins < $item->cost) {
                throw BusinessRuleException::insufficientCoins($item->cost, $user->coins);
            }

            $user->coins -= $item->cost;
            $user->save();

            $inventory = Inventory::query()->firstOrCreate(
                ['user_id' => $user->id, 'item_id' => $item->id],
                ['quantity' => 0],
            );
            $inventory->increment('quantity');

            $purchase = Purchase::query()->create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'price_paid' => $item->cost,
                'idempotency_key' => $idempotencyKey,
            ]);

            return [
                'purchase' => $purchase,
                'coins' => $user->coins,
                'quantity' => $inventory->quantity,
                'replayed' => false,
            ];
        });
    }

    private function quantityOf(User $user, Item $item): int
    {
        return (int) Inventory::query()
            ->where('user_id', $user->id)
            ->where('item_id', $item->id)
            ->value('quantity');
    }
}
