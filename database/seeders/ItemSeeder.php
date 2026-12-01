<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\SeedType;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    /**
     * Catálogo de la tienda. Precios, duraciones y efectos viven aquí (servidor).
     */
    public function run(): void
    {
        Item::updateOrCreate(
            ['name' => 'Acelerador'],
            [
                'description' => 'Reduce a 30 minutos el tiempo de espera entre cuidados manuales de un árbol durante 2 horas.',
                'cost' => 5,
                'effect_type' => Item::ACCELERATOR,
                'duration_minutes' => 120,
                'is_active' => true,
                'seed_type_id' => null,
            ],
        );

        Item::updateOrCreate(
            ['name' => 'Riego automático'],
            [
                'description' => 'Cuida automáticamente un árbol cada hora durante 6 horas, respetando su tiempo de espera.',
                'cost' => 8,
                'effect_type' => Item::AUTO_WATER,
                'duration_minutes' => 360,
                'is_active' => true,
                'seed_type_id' => null,
            ],
        );

        Item::updateOrCreate(
            ['name' => 'Semilla especial'],
            [
                'description' => 'Planta un árbol que sube de nivel con solo 3 cuidados. Entrega 7 monedas al cosecharse.',
                'cost' => 15,
                'effect_type' => Item::SPECIAL_SEED,
                'duration_minutes' => null,
                'is_active' => true,
                'seed_type_id' => SeedType::where('name', 'Semilla especial')->value('id'),
            ],
        );
    }
}
