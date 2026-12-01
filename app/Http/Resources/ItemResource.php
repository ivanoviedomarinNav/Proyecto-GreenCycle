<?php

namespace App\Http\Resources;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Item
 */
class ItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'cost' => $this->cost,
            'effect_type' => $this->effect_type,
            'duration_minutes' => $this->duration_minutes,
            'targets_tree' => $this->targetsTree(),
            'seed_type' => $this->whenLoaded('seedType', fn () => $this->seedType === null ? null : [
                'id' => $this->seedType->id,
                'name' => $this->seedType->name,
                'cuidados_por_nivel' => $this->seedType->cuidados_por_nivel,
                'monedas_cosecha' => $this->seedType->monedas_cosecha,
            ]),
        ];
    }
}
