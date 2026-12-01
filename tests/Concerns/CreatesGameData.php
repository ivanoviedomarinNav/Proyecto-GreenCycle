<?php

namespace Tests\Concerns;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;

trait CreatesGameData
{
    protected function basicSeed(): SeedType
    {
        return SeedType::firstOrCreate(
            ['name' => 'Árbol básico'],
            ['cuidados_por_nivel' => 5, 'monedas_cosecha' => 10, 'is_starter' => true],
        );
    }

    protected function specialSeed(): SeedType
    {
        return SeedType::firstOrCreate(
            ['name' => 'Semilla especial'],
            ['cuidados_por_nivel' => 3, 'monedas_cosecha' => 7, 'is_starter' => false],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function treeFor(User $user, array $attributes = [], ?SeedType $seedType = null): Tree
    {
        return Tree::create(array_merge([
            'user_id' => $user->id,
            'seed_type_id' => ($seedType ?? $this->basicSeed())->id,
            'nivel' => 0,
            'salud' => 100,
            'progreso' => 0,
            'estado' => Tree::ACTIVE,
        ], $attributes));
    }

    /**
     * Ítem del catálogo con los valores del enunciado.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function catalogItem(string $effectType, array $attributes = []): Item
    {
        $defaults = match ($effectType) {
            Item::ACCELERATOR => ['name' => 'Acelerador', 'cost' => 5, 'duration_minutes' => 120],
            Item::AUTO_WATER => ['name' => 'Riego automático', 'cost' => 8, 'duration_minutes' => 360],
            Item::SPECIAL_SEED => [
                'name' => 'Semilla especial',
                'cost' => 15,
                'duration_minutes' => null,
                'seed_type_id' => $this->specialSeed()->id,
            ],
        };

        return Item::firstOrCreate(
            ['effect_type' => $effectType],
            array_merge($defaults, ['description' => 'Descripción de prueba.', 'is_active' => true], $attributes),
        );
    }

    protected function giveItem(User $user, Item $item, int $quantity = 1): void
    {
        Inventory::updateOrCreate(
            ['user_id' => $user->id, 'item_id' => $item->id],
            ['quantity' => $quantity],
        );
    }

    protected function quantityOf(User $user, Item $item): int
    {
        return (int) Inventory::where('user_id', $user->id)->where('item_id', $item->id)->value('quantity');
    }
}
