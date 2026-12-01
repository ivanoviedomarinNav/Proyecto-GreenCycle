<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeedType extends Model
{
    protected $fillable = ['name', 'cuidados_por_nivel', 'monedas_cosecha', 'is_starter'];

    protected function casts(): array
    {
        return [
            'is_starter' => 'boolean',
        ];
    }

    public function trees()
    {
        return $this->hasMany(Tree::class);
    }
}
