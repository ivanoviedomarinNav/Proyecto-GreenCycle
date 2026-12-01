<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HarvestService
{
    public function __construct(private readonly AutoCareService $autoCare) {}

    /**
     * Cosecha un árbol maduro una sola vez y acredita las monedas.
     *
     * Control de estado + bloqueo: el árbol se lee con la fila bloqueada y solo
     * un árbol MATURE puede pasar a HARVESTED; una segunda petición (doble clic,
     * reintento o solicitud simultánea) encuentra el estado HARVESTED y se rechaza.
     * La recompensa sale del catálogo (tipo de semilla), nunca del cliente.
     *
     * El usuario siempre se bloquea primero (ningún flujo pide el bloqueo del usuario
     * después del de un árbol), lo que evita interbloqueos.
     *
     * @return array{tree: Tree, reward: int, coins: int}
     *
     * @throws BusinessRuleException
     */
    public function harvest(Tree $tree): array
    {
        $outcome = DB::transaction(function () use ($tree) {
            $user = User::query()->lockForUpdate()->findOrFail($tree->user_id);

            $tree = Tree::query()
                ->with('seedType')
                ->lockForUpdate()
                ->findOrFail($tree->getKey());

            // El riego automático pudo haber hecho madurar al árbol.
            $this->autoCare->catchUp($tree);

            if ($tree->estado !== Tree::MATURE) {
                // Se devuelve (no se lanza) para confirmar el riego automático ya aplicado.
                return BusinessRuleException::treeNotHarvestable($tree->estado);
            }

            $reward = $tree->seedType->monedas_cosecha;

            $user->coins += $reward;
            $user->save();

            $tree->estado = Tree::HARVESTED;
            $tree->harvested_at = now();
            $tree->save();

            return ['tree' => $tree, 'reward' => $reward, 'coins' => $user->coins];
        });

        if ($outcome instanceof BusinessRuleException) {
            throw $outcome;
        }

        return $outcome;
    }
}
