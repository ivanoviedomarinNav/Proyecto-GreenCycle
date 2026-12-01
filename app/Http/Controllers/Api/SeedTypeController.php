<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SeedType;
use Illuminate\Http\JsonResponse;

class SeedTypeController extends Controller
{
    /**
     * GET /api/seed-types: semillas que se pueden plantar libremente.
     */
    public function index(): JsonResponse
    {
        return response()->json(
            SeedType::query()
                ->where('is_starter', true)
                ->orderBy('id')
                ->get(['id', 'name', 'cuidados_por_nivel', 'monedas_cosecha'])
        );
    }
}
