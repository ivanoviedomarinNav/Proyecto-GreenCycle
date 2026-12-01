<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesGameData;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use CreatesGameData;
    use RefreshDatabase;

    public function test_the_catalog_lists_only_active_items_with_server_prices(): void
    {
        $this->catalogItem(Item::AUTO_WATER);
        $this->catalogItem(Item::ACCELERATOR);
        $this->catalogItem(Item::SPECIAL_SEED, ['is_active' => false]);
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/shop/items');

        $response
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.name', 'Acelerador')
            ->assertJsonPath('0.cost', 5)
            ->assertJsonPath('0.effect_type', Item::ACCELERATOR)
            ->assertJsonPath('0.duration_minutes', 120)
            ->assertJsonPath('0.targets_tree', true)
            ->assertJsonPath('1.name', 'Riego automático')
            ->assertJsonPath('1.cost', 8)
            ->assertJsonStructure([['id', 'name', 'description', 'cost', 'effect_type', 'duration_minutes', 'targets_tree']]);
    }

    public function test_the_special_seed_exposes_its_seed_type(): void
    {
        $this->catalogItem(Item::SPECIAL_SEED);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/shop/items')
            ->assertOk()
            ->assertJsonPath('0.cost', 15)
            ->assertJsonPath('0.targets_tree', false)
            ->assertJsonPath('0.seed_type.cuidados_por_nivel', 3)
            ->assertJsonPath('0.seed_type.monedas_cosecha', 7);
    }

    public function test_a_purchase_updates_balance_inventory_and_history_atomically(): void
    {
        $user = User::factory()->withCoins(20)->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', ['item_id' => $item->id])
            ->assertCreated()
            ->assertJsonPath('replayed', false)
            ->assertJsonPath('coins', 15)
            ->assertJsonPath('quantity', 1)
            ->assertJsonPath('purchase.item_id', $item->id)
            ->assertJsonPath('purchase.price_paid', 5);

        $this->assertSame(15, $user->fresh()->coins);
        $this->assertSame(1, $this->quantityOf($user, $item));
        $this->assertDatabaseHas('purchases', ['user_id' => $user->id, 'item_id' => $item->id, 'price_paid' => 5]);
    }

    public function test_buying_the_same_item_again_adds_one_more_unit(): void
    {
        $user = User::factory()->withCoins(20)->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', ['item_id' => $item->id])->assertCreated();
        $this->postJson('/api/shop/purchases', ['item_id' => $item->id])->assertCreated()->assertJsonPath('quantity', 2);

        $this->assertSame(10, $user->fresh()->coins);
        $this->assertSame(1, Inventory::where('user_id', $user->id)->count());
        $this->assertSame(2, Purchase::count());
    }

    public function test_a_purchase_with_the_exact_balance_leaves_zero_coins(): void
    {
        $user = User::factory()->withCoins(5)->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', ['item_id' => $item->id])->assertCreated()->assertJsonPath('coins', 0);
    }

    public function test_insufficient_balance_rejects_the_purchase_without_changing_anything(): void
    {
        $user = User::factory()->withCoins(4)->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', ['item_id' => $item->id])
            ->assertStatus(422)
            ->assertJson(['code' => 'INSUFFICIENT_COINS', 'price' => 5, 'coins' => 4]);

        $this->assertSame(4, $user->fresh()->coins);
        $this->assertSame(0, Inventory::count());
        $this->assertSame(0, Purchase::count());
    }

    public function test_unknown_or_inactive_items_cannot_be_bought(): void
    {
        $user = User::factory()->withCoins(50)->create();
        $inactive = $this->catalogItem(Item::AUTO_WATER, ['is_active' => false]);
        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', ['item_id' => 999])
            ->assertStatus(422)->assertJsonValidationErrors(['item_id']);
        $this->postJson('/api/shop/purchases', ['item_id' => $inactive->id])
            ->assertStatus(422)->assertJsonValidationErrors(['item_id']);
        $this->postJson('/api/shop/purchases', [])
            ->assertStatus(422)->assertJsonValidationErrors(['item_id']);

        $this->assertSame(50, $user->fresh()->coins);
    }

    public function test_the_client_cannot_define_price_or_quantity(): void
    {
        $user = User::factory()->withCoins(20)->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', ['item_id' => $item->id, 'cost' => 0, 'price' => 0, 'quantity' => 50])
            ->assertCreated()
            ->assertJsonPath('purchase.price_paid', 5)
            ->assertJsonPath('quantity', 1);

        $this->assertSame(15, $user->fresh()->coins);
    }

    public function test_a_retry_with_the_same_idempotency_key_does_not_charge_twice(): void
    {
        $user = User::factory()->withCoins(20)->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        Sanctum::actingAs($user);
        $headers = ['Idempotency-Key' => 'compra-1'];

        $first = $this->postJson('/api/shop/purchases', ['item_id' => $item->id], $headers)
            ->assertCreated()->assertJsonPath('replayed', false);

        $second = $this->postJson('/api/shop/purchases', ['item_id' => $item->id], $headers)
            ->assertOk()
            ->assertJsonPath('replayed', true)
            ->assertJsonPath('coins', 15)
            ->assertJsonPath('quantity', 1);

        $this->assertSame($first->json('purchase.id'), $second->json('purchase.id'));
        $this->assertSame(15, $user->fresh()->coins);
        $this->assertSame(1, $this->quantityOf($user, $item));
        $this->assertSame(1, Purchase::count());
    }

    public function test_an_idempotency_key_cannot_be_reused_for_a_different_item(): void
    {
        $user = User::factory()->withCoins(50)->create();
        $accelerator = $this->catalogItem(Item::ACCELERATOR);
        $water = $this->catalogItem(Item::AUTO_WATER);
        Sanctum::actingAs($user);
        $headers = ['Idempotency-Key' => 'misma-llave'];

        $this->postJson('/api/shop/purchases', ['item_id' => $accelerator->id], $headers)->assertCreated();
        $this->postJson('/api/shop/purchases', ['item_id' => $water->id], $headers)
            ->assertStatus(409)->assertJsonPath('code', 'IDEMPOTENCY_KEY_REUSED');

        $this->assertSame(45, $user->fresh()->coins);
        $this->assertSame(0, $this->quantityOf($user, $water));
    }

    public function test_idempotency_keys_are_independent_between_users(): void
    {
        $item = $this->catalogItem(Item::ACCELERATOR);
        $a = User::factory()->withCoins(10)->create();
        $b = User::factory()->withCoins(10)->create();

        Sanctum::actingAs($a);
        $this->postJson('/api/shop/purchases', ['item_id' => $item->id], ['Idempotency-Key' => 'k'])->assertCreated();

        Sanctum::actingAs($b);
        $this->postJson('/api/shop/purchases', ['item_id' => $item->id], ['Idempotency-Key' => 'k'])
            ->assertCreated()->assertJsonPath('replayed', false);

        $this->assertSame(5, $b->fresh()->coins);
    }

    public function test_an_invalid_idempotency_key_is_rejected(): void
    {
        $user = User::factory()->withCoins(20)->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', ['item_id' => $item->id], ['Idempotency-Key' => 'llave con espacios!'])
            ->assertStatus(422)->assertJsonValidationErrors(['idempotency_key']);

        $this->assertSame(20, $user->fresh()->coins);
    }

    public function test_shop_endpoints_require_authentication(): void
    {
        $item = $this->catalogItem(Item::ACCELERATOR);

        $this->getJson('/api/shop/items')->assertUnauthorized();
        $this->postJson('/api/shop/purchases', ['item_id' => $item->id])->assertUnauthorized();
    }
}
