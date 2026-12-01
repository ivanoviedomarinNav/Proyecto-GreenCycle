<?php

namespace Tests\Feature;

use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesGameData;
use Tests\TestCase;

class TreePlantingTest extends TestCase
{
    use CreatesGameData;
    use RefreshDatabase;

    public function test_a_user_cannot_exceed_the_active_tree_limit(): void
    {
        config(['greencycle.max_active_trees' => 2]);
        $user = User::factory()->create();
        $seed = $this->basicSeed();
        Sanctum::actingAs($user);

        $this->postJson('/api/trees', ['seed_type_id' => $seed->id])->assertCreated();
        $this->postJson('/api/trees', ['seed_type_id' => $seed->id])->assertCreated();

        $this->postJson('/api/trees', ['seed_type_id' => $seed->id])
            ->assertStatus(409)
            ->assertJson(['code' => 'TREE_LIMIT_REACHED', 'max_active_trees' => 2]);

        $this->assertSame(2, Tree::where('user_id', $user->id)->count());
    }

    public function test_dead_and_harvested_trees_do_not_count_toward_the_limit(): void
    {
        config(['greencycle.max_active_trees' => 1]);
        $user = User::factory()->create();
        $this->treeFor($user, ['estado' => Tree::DEAD, 'salud' => 0]);
        $this->treeFor($user, ['estado' => Tree::HARVESTED]);
        Sanctum::actingAs($user);

        $this->postJson('/api/trees', ['seed_type_id' => $this->basicSeed()->id])->assertCreated();
    }

    public function test_harvesting_frees_a_slot_to_plant_again(): void
    {
        config(['greencycle.max_active_trees' => 1]);
        $user = User::factory()->create();
        $mature = $this->treeFor($user, ['nivel' => 10, 'estado' => Tree::MATURE]);
        Sanctum::actingAs($user);

        $this->postJson('/api/trees', ['seed_type_id' => $this->basicSeed()->id])->assertStatus(409);

        $this->postJson('/api/trees/'.$mature->id.'/harvest')->assertOk();

        $this->postJson('/api/trees', ['seed_type_id' => $this->basicSeed()->id])->assertCreated();
    }

    public function test_the_limit_is_per_user(): void
    {
        config(['greencycle.max_active_trees' => 1]);
        $other = User::factory()->create();
        $this->treeFor($other);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/trees', ['seed_type_id' => $this->basicSeed()->id])->assertCreated();
    }

    public function test_a_shop_only_seed_cannot_be_planted_directly(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/trees', ['seed_type_id' => $this->specialSeed()->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['seed_type_id']);

        $this->assertSame(0, Tree::count());
    }

    public function test_seed_types_lists_only_the_starter_seeds(): void
    {
        $this->basicSeed();
        $this->specialSeed();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/seed-types')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Árbol básico');
    }

    public function test_seed_types_requires_authentication(): void
    {
        $this->getJson('/api/seed-types')->assertUnauthorized();
    }
}
