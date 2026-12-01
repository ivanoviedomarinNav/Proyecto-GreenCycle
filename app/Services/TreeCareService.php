<?php

namespace App\Services;

use App\Exceptions\TreeNotCarableException;
use App\Exceptions\TreeOnCooldownException;
use App\Models\ActiveEffect;
use App\Models\Item;
use App\Models\Tree;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

class TreeCareService
{
    public function __construct(
        private readonly TreeGrowth $growth,
        private readonly AutoCareService $autoCare,
    ) {}

    /**
     * Aplica un cuidado manual a un árbol. Toda la regla vive aquí; el cliente
     * no envía ningún dato que influya en el resultado.
     *
     * Orden de validación: estado terminal, cooldown y, solo entonces, cambios.
     *
     * @throws TreeNotCarableException
     * @throws TreeOnCooldownException
     */
    public function care(Tree $tree): Tree
    {
        $outcome = DB::transaction(function () use ($tree) {
            // Se vuelve a leer la fila bloqueada: dos peticiones simultáneas
            // no pueden aplicar el mismo cuidado dos veces.
            $tree = Tree::query()
                ->with('seedType')
                ->lockForUpdate()
                ->findOrFail($tree->getKey());

            // Si hay riego automático vigente, sus cuidados vencidos se aplican
            // antes de evaluar el cuidado manual (comparten cooldown).
            $this->autoCare->catchUp($tree);

            try {
                $this->ensureCanReceiveCare($tree);
                $this->ensureNotOnCooldown($tree);
            } catch (TreeNotCarableException|TreeOnCooldownException $rejection) {
                // Se devuelve (no se lanza) para que la transacción confirme el
                // riego automático ya aplicado; el cuidado manual no cambia nada.
                return $rejection;
            }

            $this->growth->applyCare($tree, now(), $this->cooldownMinutesFor($tree));

            return $tree;
        });

        if ($outcome instanceof Throwable) {
            throw $outcome;
        }

        return $outcome;
    }

    private function ensureCanReceiveCare(Tree $tree): void
    {
        if ($tree->estado !== Tree::ACTIVE) {
            throw new TreeNotCarableException($tree->estado);
        }
    }

    private function ensureNotOnCooldown(Tree $tree): void
    {
        if ($tree->next_care_at !== null && now()->lt($tree->next_care_at)) {
            throw new TreeOnCooldownException($tree->next_care_at);
        }
    }

    /**
     * El Acelerador reduce el cooldown de los cuidados manuales que se hagan
     * mientras esté vigente; no modifica un cooldown que ya estaba corriendo.
     */
    private function cooldownMinutesFor(Tree $tree): int
    {
        $accelerated = ActiveEffect::query()
            ->live()
            ->where('tree_id', $tree->id)
            ->whereHas('item', fn (Builder $q) => $q->where('effect_type', Item::ACCELERATOR))
            ->exists();

        return $accelerated
            ? config('greencycle.accelerated_cooldown_minutes')
            : config('greencycle.care_cooldown_minutes');
    }
}
