<?php

namespace Tests\Feature;

use App\Models\ActiveEffect;
use App\Models\Item;
use App\Models\ItemUse;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesGameData;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use CreatesGameData;
    use RefreshDatabase;

    private function use(Item $item, ?Tree $tree = null, array $headers = [], array $body = [])
    {
        if ($tree !== null) {
            $body['tree_id'] = $tree->id;
        }

        return $this->postJson('/api/inventory/'.$item->id.'/use', $body, $headers);
    }

    private function care(Tree $tree)
    {
        return $this->postJson('/api/trees/'.$tree->id.'/care');
    }

    // Consulta de inventario ---------------------------------------------

    public function test_the_inventory_shows_balance_quantities_and_active_effects_of_the_user(): void
    {
        $this->freezeTime();
        $user = User::factory()->withCoins(12)->create();
        $other = User::factory()->create();
        $accelerator = $this->catalogItem(Item::ACCELERATOR);
        $water = $this->catalogItem(Item::AUTO_WATER);
        $tree = $this->treeFor($user);
        $this->giveItem($user, $accelerator, 2);
        $this->giveItem($user, $water, 0);
        $this->giveItem($other, $water, 5);
        Sanctum::actingAs($user);

        $this->use($accelerator, $tree)->assertOk();

        $this->getJson('/api/inventory')
            ->assertOk()
            ->assertJsonPath('coins', 12)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.item.id', $accelerator->id)
            ->assertJsonPath('items.0.quantity', 1)
            ->assertJsonCount(1, 'active_effects')
            ->assertJsonPath('active_effects.0.tree_id', $tree->id)
            ->assertJsonPath('active_effects.0.item.effect_type', Item::ACCELERATOR)
            ->assertJsonPath('active_effects.0.remaining_seconds', 7200)
            ->assertJsonPath('active_effects.0.expires_at', now()->addMinutes(120)->toIso8601ZuluString());
    }

    public function test_the_inventory_of_a_new_user_is_empty(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/inventory')
            ->assertOk()
            ->assertJsonPath('coins', 0)
            ->assertExactJson(['coins' => 0, 'items' => [], 'active_effects' => []]);
    }

    public function test_inventory_endpoints_require_authentication(): void
    {
        $item = $this->catalogItem(Item::ACCELERATOR);

        $this->getJson('/api/inventory')->assertUnauthorized();
        $this->postJson('/api/inventory/'.$item->id.'/use')->assertUnauthorized();
    }

    // Acelerador -----------------------------------------------------------

    public function test_using_the_accelerator_consumes_one_unit_and_records_the_effect(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $tree = $this->treeFor($user);
        $this->giveItem($user, $item, 2);
        Sanctum::actingAs($user);

        $this->use($item, $tree)
            ->assertOk()
            ->assertJsonPath('message', 'Ítem utilizado con éxito')
            ->assertJsonPath('replayed', false)
            ->assertJsonPath('quantity', 1)
            ->assertJsonPath('tree.id', $tree->id)
            ->assertJsonPath('effect.tree_id', $tree->id)
            ->assertJsonPath('effect.expires_at', now()->addMinutes(120)->toIso8601ZuluString());

        $this->assertSame(1, $this->quantityOf($user, $item));
        $this->assertSame(1, ActiveEffect::count());
        $this->assertDatabaseHas('item_uses', ['user_id' => $user->id, 'item_id' => $item->id, 'tree_id' => $tree->id]);
    }

    public function test_the_accelerator_reduces_the_cooldown_of_future_manual_cares(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $tree = $this->treeFor($user);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $this->use($item, $tree)->assertOk();

        $this->care($tree)
            ->assertOk()
            ->assertJsonPath('tree.next_care_at', now()->addMinutes(30)->toIso8601ZuluString());

        $this->travel(29)->minutes();
        $this->care($tree)->assertStatus(409);

        $this->travel(2)->minutes();
        $this->care($tree)->assertOk()->assertJsonPath('tree.progress', 2);
    }

    public function test_the_accelerator_does_not_modify_a_cooldown_already_running(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $tree = $this->treeFor($user);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $this->care($tree)->assertOk();
        $originalNextCare = now()->addMinutes(60)->toIso8601ZuluString();

        $this->use($item, $tree)->assertOk();

        $this->care($tree)
            ->assertStatus(409)
            ->assertJsonPath('next_care_at', $originalNextCare);
    }

    public function test_the_accelerator_stops_applying_after_it_expires(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $tree = $this->treeFor($user);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $this->use($item, $tree)->assertOk();
        $this->travel(121)->minutes();

        $this->care($tree)
            ->assertOk()
            ->assertJsonPath('tree.next_care_at', now()->addMinutes(60)->toIso8601ZuluString());
    }

    public function test_the_same_effect_cannot_be_active_twice_on_a_tree_and_nothing_is_consumed(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $tree = $this->treeFor($user);
        $this->giveItem($user, $item, 2);
        Sanctum::actingAs($user);

        $this->use($item, $tree)->assertOk();

        $this->use($item, $tree)
            ->assertStatus(409)
            ->assertJson([
                'code' => 'EFFECT_ALREADY_ACTIVE',
                'expires_at' => now()->addMinutes(120)->toIso8601ZuluString(),
            ]);

        $this->assertSame(1, $this->quantityOf($user, $item));
        $this->assertSame(1, ActiveEffect::count());
        $this->assertSame(1, ItemUse::count());
    }

    public function test_an_effect_can_be_applied_again_after_it_expires_or_on_another_tree(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $first = $this->treeFor($user);
        $second = $this->treeFor($user);
        $this->giveItem($user, $item, 3);
        Sanctum::actingAs($user);

        $this->use($item, $first)->assertOk();
        $this->use($item, $second)->assertOk();

        $this->travel(121)->minutes();
        $this->use($item, $first)->assertOk();

        $this->assertSame(0, $this->quantityOf($user, $item));
    }

    // Validaciones de uso --------------------------------------------------

    public function test_an_item_that_is_not_in_the_inventory_cannot_be_used(): void
    {
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $tree = $this->treeFor($user);
        Sanctum::actingAs($user);

        $this->use($item, $tree)->assertStatus(409)->assertJsonPath('code', 'ITEM_NOT_IN_INVENTORY');

        $this->giveItem($user, $item, 0);
        $this->use($item, $tree)->assertStatus(409)->assertJsonPath('code', 'ITEM_NOT_IN_INVENTORY');

        $this->assertSame(0, ActiveEffect::count());
        $this->assertSame(0, ItemUse::count());
    }

    public function test_an_item_cannot_be_used_on_a_tree_of_another_user(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $foreignTree = $this->treeFor($owner);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $this->use($item, $foreignTree)->assertForbidden();

        $this->assertSame(1, $this->quantityOf($user, $item));
        $this->assertSame(0, ActiveEffect::count());
    }

    public function test_a_tree_is_required_for_effect_items_and_must_exist(): void
    {
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::AUTO_WATER);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $this->use($item)->assertStatus(422)->assertJsonValidationErrors(['tree_id']);
        $this->postJson('/api/inventory/'.$item->id.'/use', ['tree_id' => 999])
            ->assertStatus(422)->assertJsonValidationErrors(['tree_id']);

        $this->assertSame(1, $this->quantityOf($user, $item));
    }

    public function test_an_unknown_item_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/inventory/999/use')->assertNotFound();
    }

    public function test_effects_cannot_be_applied_to_trees_that_are_not_active(): void
    {
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $this->giveItem($user, $item, 3);
        Sanctum::actingAs($user);

        foreach ([Tree::DEAD, Tree::MATURE, Tree::HARVESTED] as $status) {
            $tree = $this->treeFor($user, ['estado' => $status]);

            $this->use($item, $tree)
                ->assertStatus(409)
                ->assertJson(['code' => 'TREE_NOT_ACTIVE', 'status' => $status]);
        }

        $this->assertSame(3, $this->quantityOf($user, $item));
        $this->assertSame(0, ActiveEffect::count());
    }

    public function test_the_client_cannot_define_the_effect_duration(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::ACCELERATOR);
        $tree = $this->treeFor($user);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $this->use($item, $tree, [], ['expires_at' => now()->addYears(5)->toIso8601ZuluString(), 'duration_minutes' => 99999])
            ->assertOk()
            ->assertJsonPath('effect.expires_at', now()->addMinutes(120)->toIso8601ZuluString());
    }

    // Semilla especial -----------------------------------------------------

    public function test_the_special_seed_plants_a_special_tree_and_consumes_the_item(): void
    {
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::SPECIAL_SEED);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $response = $this->use($item);

        $response
            ->assertOk()
            ->assertJsonPath('tree.level', 0)
            ->assertJsonPath('tree.health', 100)
            ->assertJsonPath('tree.status', Tree::ACTIVE)
            ->assertJsonPath('tree.seed_type.cuidados_por_nivel', 3)
            ->assertJsonPath('effect', null)
            ->assertJsonPath('quantity', 0);

        $this->assertSame(1, Tree::where('user_id', $user->id)->where('seed_type_id', $this->specialSeed()->id)->count());
        $this->assertSame(0, $this->quantityOf($user, $item));
    }

    public function test_a_retry_of_the_special_seed_with_the_same_key_does_not_plant_or_consume_twice(): void
    {
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::SPECIAL_SEED);
        $this->giveItem($user, $item, 2);
        Sanctum::actingAs($user);
        $headers = ['Idempotency-Key' => 'semilla-1'];

        $first = $this->use($item, null, $headers)->assertOk()->assertJsonPath('replayed', false);
        $second = $this->use($item, null, $headers)
            ->assertOk()
            ->assertJsonPath('replayed', true)
            ->assertJsonPath('quantity', 1);

        $this->assertSame($first->json('tree.id'), $second->json('tree.id'));
        $this->assertSame(1, Tree::where('user_id', $user->id)->count());
        $this->assertSame(1, $this->quantityOf($user, $item));
        $this->assertSame(1, ItemUse::count());
    }

    public function test_the_special_seed_respects_the_active_tree_limit_without_consuming(): void
    {
        config(['greencycle.max_active_trees' => 1]);
        $user = User::factory()->create();
        $item = $this->catalogItem(Item::SPECIAL_SEED);
        $this->treeFor($user);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $this->use($item)->assertStatus(409)->assertJsonPath('code', 'TREE_LIMIT_REACHED');

        $this->assertSame(1, $this->quantityOf($user, $item));
        $this->assertSame(1, Tree::where('user_id', $user->id)->count());
    }

    public function test_a_tree_id_sent_with_the_special_seed_is_ignored(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $item = $this->catalogItem(Item::SPECIAL_SEED);
        $foreign = $this->treeFor($other);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $this->use($item, $foreign)->assertOk()->assertJsonPath('tree.status', Tree::ACTIVE);

        $this->assertNotSame($foreign->id, ItemUse::first()->tree_id);
        $this->assertSame(1, Tree::where('user_id', $other->id)->count());
    }
}
