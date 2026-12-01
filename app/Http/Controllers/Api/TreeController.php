<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTreeRequest;
use App\Http\Resources\TreeResource;
use App\Models\SeedType;
use App\Models\Tree;
use App\Services\HarvestService;
use App\Services\TreeCareService;
use App\Services\TreePlantingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TreeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $trees = $request->user()
            ->trees()
            ->with('seedType')
            ->latest('id')
            ->get();

        return TreeResource::collection($trees);
    }

    public function show(Request $request, Tree $tree): TreeResource
    {
        $this->authorize('view', $tree);

        return new TreeResource($tree->load('seedType'));
    }

    public function store(StoreTreeRequest $request, TreePlantingService $planting): TreeResource
    {
        $seedType = SeedType::query()->findOrFail($request->validated('seed_type_id'));

        // JsonResource responde 201 automáticamente al ser un registro recién creado.
        return new TreeResource($planting->plant($request->user(), $seedType));
    }

    /**
     * POST /api/trees/{tree}/care
     *
     * 1) Propiedad (403) 2) Estado terminal (409) 3) Cooldown (409) 4) Cuidado (200).
     */
    public function care(Tree $tree, TreeCareService $service): JsonResponse
    {
        $this->authorize('care', $tree);

        $tree = $service->care($tree);

        return response()->json([
            'message' => 'Cuidado aplicado con éxito',
            'tree' => new TreeResource($tree),
        ]);
    }

    /**
     * POST /api/trees/{tree}/harvest
     *
     * Solo un árbol MATURE se cosecha, una única vez; la recompensa la define el servidor.
     */
    public function harvest(Tree $tree, HarvestService $service): JsonResponse
    {
        $this->authorize('harvest', $tree);

        $result = $service->harvest($tree);

        return response()->json([
            'message' => 'Cosecha realizada con éxito',
            'reward' => $result['reward'],
            'coins' => $result['coins'],
            'tree' => new TreeResource($result['tree']),
        ]);
    }

    /**
     * POST /api/trees/{tree}/care
     *
     * 1) Propiedad (403) 2) Estado terminal (409) 3) Cooldown (409) 4) Cuidado (200).
     */
    public function care(Tree $tree, TreeCareService $service): JsonResponse
    {
        $this->authorize('care', $tree);

        $tree = $service->care($tree);

        return response()->json([
            'message' => 'Cuidado aplicado con éxito',
            'tree' => new TreeResource($tree),
        ]);
    }
}
