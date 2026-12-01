<?php

namespace Tests\Feature;

use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesGameData;
use Tests\TestCase;

class HarvestTest extends TestCase
{
    use CreatesGameData;
    use RefreshDatabase;

    private function harvest(Tree $tree)
    {
        return $this->postJson('/api/trees/'.$tree->id.'/harvest');
    }

    public function test_a_mature_tree_is_harvested_and_the_server_credits_the_reward(): void
    {
        $this->freezeTime();
        $user = User::factory()->withCoins(3)->create();
        $tree = $this->treeFor($user, ['nivel' => 10, 'estado' => Tree::MATURE]);
        Sanctum::actingAs($user);

        $this->harvest($tree)
            ->assertOk()
            ->assertJsonPath('message', 'Cosecha realizada con éxito')
            ->assertJsonPath('reward', 10)
            ->assertJsonPath('coins', 13)
            ->assertJsonPath('tree.status', Tree::HARVESTED);

        $tree->refresh();
        $this->assertSame(Tree::HARVESTED, $tree->estado);
        $this->assertSame(now()->toIso8601ZuluString(), $tree->harvested_at->toIso8601ZuluString());
        $this->assertSame(13, $user->fresh()->coins);
    }

    public function test_the_reward_depends_on_the_seed_type_defined_in_the_catalog(): void
    {
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['nivel' => 10, 'estado' => Tree::MATURE], $this->specialSeed());
        Sanctum::actingAs($user);

        $this->harvest($tree)->assertOk()->assertJsonPath('reward', 7);

        $this->assertSame(7, $user->fresh()->coins);
    }

    public function test_a_tree_can_only_be_harvested_once(): void
    {
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['nivel' => 10, 'estado' => Tree::MATURE]);
        Sanctum::actingAs($user);

        $this->harvest($tree)->assertOk();
        $firstHarvestAt = $tree->fresh()->harvested_at;

        $this->harvest($tree)
            ->assertStatus(409)
            ->assertJson(['code' => 'TREE_NOT_HARVESTABLE', 'status' => Tree::HARVESTED]);

        $this->assertSame(10, $user->fresh()->coins);
        $this->assertTrue($tree->fresh()->harvested_at->equalTo($firstHarvestAt));
    }

    public function test_a_tree_that_is_not_mature_cannot_be_harvested(): void
    {
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['nivel' => 9, 'progreso' => 4]);
        Sanctum::actingAs($user);

        $this->harvest($tree)
            ->assertStatus(409)
            ->assertJson(['code' => 'TREE_NOT_HARVESTABLE', 'status' => Tree::ACTIVE]);

        $this->assertSame(0, $user->fresh()->coins);
        $this->assertSame(Tree::ACTIVE, $tree->fresh()->estado);
    }

    public function test_a_dead_tree_cannot_be_harvested(): void
    {
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['estado' => Tree::DEAD, 'salud' => 0]);
        Sanctum::actingAs($user);

        $this->harvest($tree)->assertStatus(409)->assertJsonPath('status', Tree::DEAD);

        $this->assertSame(0, $user->fresh()->coins);
    }

    public function test_a_user_cannot_harvest_a_tree_of_another_user(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $tree = $this->treeFor($owner, ['nivel' => 10, 'estado' => Tree::MATURE]);
        Sanctum::actingAs($intruder);

        $this->harvest($tree)->assertForbidden();

        $this->assertSame(0, $owner->fresh()->coins);
        $this->assertSame(0, $intruder->fresh()->coins);
        $this->assertSame(Tree::MATURE, $tree->fresh()->estado);
    }

    public function test_the_client_cannot_define_the_reward(): void
    {
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['nivel' => 10, 'estado' => Tree::MATURE]);
        Sanctum::actingAs($user);

        $this->postJson('/api/trees/'.$tree->id.'/harvest', ['reward' => 9999, 'coins' => 9999])
            ->assertOk()
            ->assertJsonPath('reward', 10);

        $this->assertSame(10, $user->fresh()->coins);
    }

    public function test_harvest_requires_authentication_and_an_existing_tree(): void
    {
        $tree = $this->treeFor(User::factory()->create(), ['nivel' => 10, 'estado' => Tree::MATURE]);

        $this->harvest($tree)->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/trees/999/harvest')->assertNotFound();
    }

    public function test_a_tree_matured_by_care_can_be_harvested_end_to_end(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['nivel' => 9, 'progreso' => 4]);
        Sanctum::actingAs($user);

        $this->postJson('/api/trees/'.$tree->id.'/care')->assertOk()->assertJsonPath('tree.status', Tree::MATURE);
        $this->harvest($tree)->assertOk()->assertJsonPath('coins', 10);
    }
}
