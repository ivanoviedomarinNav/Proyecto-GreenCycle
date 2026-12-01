<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemUse extends Model
{
    protected $fillable = ['user_id', 'item_id', 'tree_id', 'active_effect_id', 'idempotency_key'];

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

    public function activeEffect(): BelongsTo
    {
        return $this->belongsTo(ActiveEffect::class);
    }
}
