<?php

namespace App\Http\Resources;

use App\Models\ActiveEffect;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ActiveEffect
 */
class ActiveEffectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item' => $this->whenLoaded('item', fn () => [
                'id' => $this->item->id,
                'name' => $this->item->name,
                'effect_type' => $this->item->effect_type,
            ]),
            'tree_id' => $this->tree_id,
            'starts_at' => $this->created_at?->toIso8601ZuluString(),
            'expires_at' => $this->expires_at->toIso8601ZuluString(),
            'remaining_seconds' => max(0, (int) ceil(now()->diffInSeconds($this->expires_at, false))),
        ];
    }
}
