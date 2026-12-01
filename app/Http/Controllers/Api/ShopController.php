<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Services\ShopService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShopController extends Controller
{
    /**
     * GET /api/shop/items: catálogo con precios y efectos, definido por el servidor.
     */
    public function items(): AnonymousResourceCollection
    {
        return ItemResource::collection(
            Item::query()->active()->with('seedType')->orderBy('cost')->orderBy('id')->get()
        );
    }

    /**
     * POST /api/shop/purchases: compra atómica con validación de saldo.
     */
    public function purchase(PurchaseRequest $request, ShopService $shop): JsonResponse
    {
        $item = Item::query()->findOrFail($request->validated('item_id'));

        $result = $shop->purchase($request->user(), $item, $request->validated('idempotency_key'));

        return response()->json([
            'message' => $result['replayed']
                ? 'Compra ya registrada anteriormente; no se cobró de nuevo.'
                : 'Compra realizada con éxito',
            'replayed' => $result['replayed'],
            'purchase' => [
                'id' => $result['purchase']->id,
                'item_id' => $result['purchase']->item_id,
                'price_paid' => $result['purchase']->price_paid,
                'created_at' => $result['purchase']->created_at?->toIso8601ZuluString(),
            ],
            'coins' => $result['coins'],
            'quantity' => $result['quantity'],
        ], $result['replayed'] ? 200 : 201);
    }
}
