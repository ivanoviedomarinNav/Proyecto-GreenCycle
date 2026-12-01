<?php

namespace App\Services;

use App\Models\Tree;
use Carbon\CarbonInterface;

/**
 * Regla única de "un cuidado": la usan el cuidado manual y el riego automático,
 * de modo que ambos producen exactamente el mismo resultado.
 */
class TreeGrowth
{
    public function applyCare(Tree $tree, CarbonInterface $at, int $cooldownMinutes): void
    {
        $careForNextLevel = max(1, $tree->seedType->cuidados_por_nivel);
        $maxLevel = config('greencycle.max_level');

        $tree->progreso += 1;
        $tree->salud = min(
            config('greencycle.max_health'),
            $tree->salud + config('greencycle.health_per_care'),
        );

        if ($tree->progreso >= $careForNextLevel) {
            $tree->nivel = min($maxLevel, $tree->nivel + 1);
            $tree->progreso = 0;
        }

        if ($tree->nivel >= $maxLevel) {
            $tree->estado = Tree::MATURE;
        }

        $tree->last_cared_at = $at;
        $tree->next_care_at = $at->copy()->addMinutes(max(1, $cooldownMinutes));

        $tree->save();
    }
}
