<?php

namespace Tests\Feature;

use App\Models\ActiveEffect;
use App\Models\Item;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesGameData;
use Tests\TestCase;

class AutoCareTest extends TestCase
{
    use CreatesGameData;
    use RefreshDatabase;

    private function activateWater(User $user, Tree $tree): Item
    {
        $item = $this->catalogItem(Item::AUTO_WATER);
        $this->giveItem($user, $item);
        Sanctum::actingAs($user);

        $this->postJson('/api/inventory/'.$item->id.'/use', ['tree_id' => $tree->id])->assertOk();

        return $item;
    }

    public function test_the_auto_water_cares_immediately_when_the_tree_is_ready(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['salud' => 50]);

        $this->activateWater($user, $tree);

        $tree->refresh();
        $this->assertSame(1, $tree->progreso);
        $this->assertSame(70, $tree->salud);
        $this->assertSame(now()->addMinutes(60)->toIso8601ZuluString(), $tree->next_care_at->toIso8601ZuluString());
        $this->assertSame(
            now()->addMinutes(360)->toIso8601ZuluString(),
            ActiveEffect::first()->expires_at->toIso8601ZuluString(),
        );
    }

    public function test_the_auto_water_waits_for_the_running_cooldown_before_the_first_care(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['progreso' => 2, 'next_care_at' => now()->addMinutes(20)]);

        $this->activateWater($user, $tree);

        $this->assertSame(2, $tree->fresh()->progreso);

        $this->travel(21)->minutes();
        $this->artisan('trees:auto-care')->assertSuccessful();

        $this->assertSame(3, $tree->fresh()->progreso);
    }

    public function test_the_scheduled_command_applies_one_care_per_cooldown_and_is_idempotent(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user);
        $this->activateWater($user, $tree);

        $this->travel(3)->hours();
        $this->artisan('trees:auto-care')->assertSuccessful();

        // Cuidados en t0, +1h, +2h y +3h.
        $this->assertSame(4, $tree->fresh()->progreso);

        $this->artisan('trees:auto-care')->assertSuccessful();
        $this->artisan('trees:auto-care')->assertSuccessful();

        $this->assertSame(4, $tree->fresh()->progreso);
    }

    public function test_the_auto_water_stops_when_the_effect_expires(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user);
        $this->activateWater($user, $tree);

        $this->travel(10)->hours();
        $this->artisan('trees:auto-care')->assertSuccessful();

        // 6 cuidados en [0h, 6h): suben un nivel (5 cuidados) y queda 1 de progreso.
        $tree->refresh();
        $this->assertSame(1, $tree->nivel);
        $this->assertSame(1, $tree->progreso);

        $effect = ActiveEffect::first();
        $this->assertTrue($effect->last_processed_at->equalTo($effect->expires_at));

        $this->artisan('trees:auto-care')->assertSuccessful();
        $this->assertSame(1, $tree->fresh()->progreso);
    }

    public function test_the_auto_water_shares_the_cooldown_with_the_manual_care(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user);
        $this->activateWater($user, $tree);

        $this->postJson('/api/trees/'.$tree->id.'/care')
            ->assertStatus(409)
            ->assertJsonPath('code', 'TREE_ON_COOLDOWN')
            ->assertJsonPath('next_care_at', now()->addMinutes(60)->toIso8601ZuluString());

        // Pasada una hora el riego ya cuidó: el cuidado manual debe esperar de nuevo.
        $this->travel(61)->minutes();
        $this->postJson('/api/trees/'.$tree->id.'/care')
            ->assertStatus(409)
            ->assertJsonPath('code', 'TREE_ON_COOLDOWN');

        $this->assertSame(2, $tree->fresh()->progreso);
    }

    public function test_a_manual_care_after_the_effect_expired_still_receives_the_pending_auto_cares(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user);
        $this->activateWater($user, $tree);

        $this->travel(7)->hours();

        $this->postJson('/api/trees/'.$tree->id.'/care')->assertOk();

        // 6 automáticos + 1 manual = 7 cuidados: nivel 1 y progreso 2.
        $tree->refresh();
        $this->assertSame(1, $tree->nivel);
        $this->assertSame(2, $tree->progreso);
    }

    public function test_the_auto_water_stops_when_the_tree_matures(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['nivel' => 9, 'progreso' => 3]);
        $this->activateWater($user, $tree);

        $this->travel(61)->minutes();
        $this->artisan('trees:auto-care')->assertSuccessful();

        $tree->refresh();
        $this->assertSame(Tree::MATURE, $tree->estado);
        $this->assertSame(10, $tree->nivel);

        $this->travel(5)->hours();
        $this->artisan('trees:auto-care')->assertSuccessful();

        $this->assertSame(0, $tree->fresh()->progreso);

        $this->postJson('/api/trees/'.$tree->id.'/harvest')->assertOk();
    }

    public function test_a_tree_matured_by_the_auto_water_can_be_harvested_without_waiting_for_the_scheduler(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user, ['nivel' => 9, 'progreso' => 3]);
        $this->activateWater($user, $tree);

        $this->travel(61)->minutes();

        $this->postJson('/api/trees/'.$tree->id.'/harvest')
            ->assertOk()
            ->assertJsonPath('reward', 10);
    }

    public function test_the_accelerator_does_not_change_the_auto_water_cadence(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tree = $this->treeFor($user);
        $accelerator = $this->catalogItem(Item::ACCELERATOR);
        $this->giveItem($user, $accelerator);
        $this->activateWater($user, $tree);

        $this->postJson('/api/inventory/'.$accelerator->id.'/use', ['tree_id' => $tree->id])->assertOk();

        $this->travel(2)->hours();
        $this->artisan('trees:auto-care')->assertSuccessful();

        // Cuidados automáticos en t0, +1h y +2h.
        $this->assertSame(3, $tree->fresh()->progreso);
    }

    public function test_the_command_works_with_no_effects_and_is_scheduled_every_minute(): void
    {
        $this->artisan('trees:auto-care')
            ->expectsOutputToContain('Cuidados aplicados: 0')
            ->assertSuccessful();

        $this->artisan('schedule:list')
            ->expectsOutputToContain('trees:auto-care')
            ->assertSuccessful();
    }
}
