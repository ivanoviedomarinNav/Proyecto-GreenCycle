<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TreePlantingService
{
    /**
     * Planta un árbol nuevo con los valores iniciales definidos por el servidor.
     *
     * Se bloquea la fila del usuario para que dos peticiones simultáneas no
     * superen el límite de árboles activos.
     *
     * @throws BusinessRuleException
     */
    public function plant(User $user, SeedType $seedType): Tree
    {
        return DB::transaction(function () use ($user, $seedType) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            $max = config('greencycle.max_active_trees');
            $occupied = Tree::query()
                ->where('user_id', $user->id)
                ->whereIn('estado', [Tree::ACTIVE, Tree::MATURE])
                ->count();

            if ($occupied >= $max) {
                throw BusinessRuleException::treeLimitReached($max);
            }

            return $user->trees()->create([
                'seed_type_id' => $seedType->id,
                'nivel' => 0,
                'salud' => 100,
                'progreso' => 0,
                'estado' => Tree::ACTIVE,
            ])->load('seedType');
        });
    }
}
