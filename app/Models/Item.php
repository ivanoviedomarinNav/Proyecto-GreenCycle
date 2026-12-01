<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Item extends Model
{
    public const ACCELERATOR = 'ACCELERATOR';

    public const AUTO_WATER = 'AUTO_WATER';

    public const SPECIAL_SEED = 'SPECIAL_SEED';

    protected $fillable = [
        'name',
        'description',
        'cost',
        'effect_type',
        'duration_minutes',
        'is_active',
        'seed_type_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function seedType(): BelongsTo
    {
        return $this->belongsTo(SeedType::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Los efectos (acelerador, riego) se aplican a un árbol elegido; la semilla planta uno nuevo.
     */
    public function targetsTree(): bool
    {
        return in_array($this->effect_type, [self::ACCELERATOR, self::AUTO_WATER], true);
    }
}
