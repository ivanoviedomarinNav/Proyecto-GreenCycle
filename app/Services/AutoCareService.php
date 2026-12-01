<?php

namespace App\Services;

use App\Models\ActiveEffect;
use App\Models\Item;
use App\Models\Tree;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Riego automático.
 *
 * Reglas (documentadas en el README):
 *  - Respeta el mismo cooldown que el cuidado manual: ambos comparten `next_care_at`.
 *  - Cuida a la cadencia del cooldown mientras el efecto esté vigente: [inicio, expiración).
 *  - Se detiene cuando el árbol deja de estar ACTIVE (por ejemplo, al madurar).
 *
 * El cálculo "se pone al día" reproduciendo los cuidados que debieron ocurrir,
 * por lo que es idempotente y da el mismo resultado lo ejecute el Scheduler,
 * una petición del usuario o ambos.
 */
class AutoCareService
{
    public function __construct(private readonly TreeGrowth $growth) {}

    /**
     * Aplica los cuidados automáticos pendientes. Debe llamarse con la fila del
     * árbol bloqueada, dentro de una transacción.
     *
     * @return int Cuidados aplicados
     */
    public function catchUp(Tree $tree, ?CarbonInterface $now = null): int
    {
        $now ??= now();
        $applied = 0;

        $effects = ActiveEffect::query()
            ->where('tree_id', $tree->id)
            ->whereHas('item', fn (Builder $q) => $q->where('effect_type', Item::AUTO_WATER))
            ->pending()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($effects as $effect) {
            $cursor = $tree->next_care_at !== null && $tree->next_care_at->gt($effect->created_at)
                ? $tree->next_care_at->copy()
                : $effect->created_at->copy();

            while (
                $tree->estado === Tree::ACTIVE
                && $cursor->lt($effect->expires_at)
                && $cursor->lte($now)
            ) {
                $this->growth->applyCare($tree, $cursor, config('greencycle.care_cooldown_minutes'));
                $applied++;
                $cursor = $tree->next_care_at->copy();
            }

            $effect->last_processed_at = $effect->expires_at->lt($now) ? $effect->expires_at : $now;
            $effect->save();
        }

        return $applied;
    }

    /**
     * Versión autónoma (abre su propia transacción y bloquea el árbol).
     * La usa el comando programado.
     */
    public function sync(int $treeId): int
    {
        return DB::transaction(function () use ($treeId) {
            $tree = Tree::query()->with('seedType')->lockForUpdate()->find($treeId);

            return $tree === null ? 0 : $this->catchUp($tree);
        });
    }
}
