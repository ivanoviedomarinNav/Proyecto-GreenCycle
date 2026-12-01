<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActiveEffect extends Model
{
    protected $fillable = ['user_id', 'item_id', 'tree_id', 'expires_at', 'last_processed_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_processed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function tree(): BelongsTo
    {
        return $this->belongsTo(Tree::class);
    }

    /**
     * Efectos vigentes: todavía no expiran.
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('expires_at', '>', now());
    }

    /**
     * Efectos con riego automático por procesar (el procesado aún no llega a su expiración).
     */
    public function scopePending(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $q->whereNull('last_processed_at')
                ->orWhereColumn('last_processed_at', '<', 'expires_at');
        });
    }
}
