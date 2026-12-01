<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_create_the_catalog_and_the_demo_user(): void
    {
        $this->seed();

        $this->assertDatabaseCount('seed_types', 2);
        $this->assertDatabaseCount('items', 3);
        $this->assertSame(1, SeedType::where('is_starter', true)->count());

        $demo = User::where('email', 'UsuarioPrueba@gmail.com')->first();
        $this->assertNotNull($demo);
        $this->assertTrue(Hash::check('Prueba123', $demo->password));
        $this->assertSame(20, $demo->coins);

        // La cuenta demo permite probar cuidado, madurez y cosecha de inmediato.
        $this->assertSame(1, $demo->trees()->where('estado', Tree::MATURE)->count());
        $this->assertSame(3, $demo->trees()->count());

        $special = Item::where('effect_type', Item::SPECIAL_SEED)->first();
        $this->assertSame('Semilla especial', $special->seedType->name);
        $this->assertSame(15, $special->cost);
    }

    public function test_seeders_are_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(2, SeedType::count());
        $this->assertSame(3, Item::count());
        $this->assertSame(1, User::where('email', 'UsuarioPrueba@gmail.com')->count());
        $this->assertSame(3, User::where('email', 'UsuarioPrueba@gmail.com')->first()->trees()->count());
        $this->assertSame(20, User::where('email', 'UsuarioPrueba@gmail.com')->first()->coins);
    }
}
