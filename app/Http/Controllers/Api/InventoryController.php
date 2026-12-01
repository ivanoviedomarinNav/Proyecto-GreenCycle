<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UseItemRequest;
use App\Http\Resources\ActiveEffectResource;
use App\Http\Resources\ItemResource;
use App\Http\Resources\TreeResource;
use App\Models\ActiveEffect;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Tree;
use App\Services\ItemUseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    /**
     * GET /api/inventory: saldo, cantidades disponibles y efectos vigentes.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = Inventory::query()
            ->where('user_id', $user->id)
            ->where('quantity', '>', 0)
            ->with('item.seedType')
            ->orderBy('item_id')
            ->get();

        $effects = ActiveEffect::query()
            ->live()
            ->where('user_id', $user->id)
            ->with('item')
            ->orderBy('expires_at')
            ->get();

        return response()->json([
            'coins' => $user->coins,
            'items' => $items->map(fn (Inventory $row) => [
                'item' => new ItemResource($row->item),
                'quantity' => $row->quantity,
            ])->values(),
            'active_effects' => ActiveEffectResource::collection($effects),
        ]);
    }

    /**
     * POST /api/inventory/{item}/use: consume una unidad y aplica el ítem.
     */
    public function use(UseItemRequest $request, Item $item, ItemUseService $service): JsonResponse
    {
        $tree = null;

        if ($item->targetsTree()) {
            $tree = Tree::query()->findOrFail($request->validated('tree_id'));
            $this->authorize('useItem', $tree);
        }

        $result = $service->use($request->user(), $item, $tree, $request->validated('idempotency_key'));

        return response()->json([
            'message' => $result['replayed']
                ? 'Uso ya registrado anteriormente; no se consumió de nuevo.'
                : 'Ítem utilizado con éxito',
            'replayed' => $result['replayed'],
            'item' => ['id' => $item->id, 'name' => $item->name, 'effect_type' => $item->effect_type],
            'quantity' => $result['quantity'],
            'tree' => $result['tree'] === null ? null : new TreeResource($result['tree']),
            'effect' => $result['effect'] === null ? null : new ActiveEffectResource($result['effect']),
        ]);
    }
}
