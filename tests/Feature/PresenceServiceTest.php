<?php

use App\Domain\Presence\Services\PresenceService;
use App\Domain\Inventory\Services\InventoryService;
use App\Models\User;
use App\Models\Producer;
use App\Models\Resource;
use Carbon\Carbon;

it('reports ansence before overwriting timestamps', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create([
        'last_active_at' => $now->copy()->subSeconds(650),
    ]);

    $result = app(PresenceService::class)->heartbeat($user, true, $now);

    expect($result->absence->awaySeconds)->toBe(650)
        ->and($result->absence->wasAway)->toBeTrue()
        ->and($user->fresh()->last_active_at->equalTo($now))->toBeTrue();
});

it('does not touch last_active_at on a passive heartbeat', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $lastActive = $now->copy()->subSeconds(30);
    $user = User::factory()->create(['last_active_at' => $lastActive]);

    app(PresenceService::class)->heartbeat($user, false, $now);

    $fresh = $user->fresh();

    expect($fresh->last_seen_at->equalTo($now))->toBeTrue()
        ->and($fresh->last_active_at->equalTo($lastActive))->toBeTrue();
});

it('returns quests', function () {
    $this->postJson('/heartbeat', ['active' => true])->assertUnauthorized();
});

it('returns absence data to an authenticated player', function () {
    $user = User::factory()->create(['last_active_at' => now()->subMinutes(10)]);

    $this->actingAs($user)
        ->postJson('/heartbeat', ['active' => true])
        ->assertOk()
        ->assertJson(['show_return_modal' => true, 'capped' => false]);
});

it('does not show the modal on a passive heartbeat', function () {
    $user = User::factory()->create(['last_active_at' => now()->subMinutes(10)]);

    $this->actingAs($user)
        ->postJson('/heartbeat', ['active' => false])
        ->assertOk()
        ->assertJson(['show_return_modal' => false]);
});

it('credits production on an active heartbeat, capped by the limit', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['last_active_at' => $now->copy()->subHours(2)]);
    $ore = Resource::factory()->create();
    Producer::factory()->create([
        'user_id' => $user->id,
        'resource_id' => $ore->id,
        'production_rate' => 1.0,
    ]);

    $result = app(PresenceService::class)->heartbeat($user, true, $now);

    expect($result->gains[0]['amount'])->toEqualWithDelta(3600.0, 0.0001)
        ->and(app(InventoryService::class)->quantity($user->id, $ore->id))
        ->toEqualWithDelta(3600.0, 0.0001);
});

it('does not credit production on a passive heartbeat', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0,);
    $user = User::factory()->create(['last_active_at' => $now->copy()->subMinutes(10)]);
    $ore = Resource::factory()->create();
    Producer::factory()->create(['user_id'=> $user->id, 'resource_id' => $ore->id]);

    $result = app(PresenceService::class)->heartbeat($user, false, $now);

    expect($result->gains)->toBe([])
        ->and(app(InventoryService::class)->quantity($user->id, $ore->id))->toEqualWithDelta(0.0, 0.0001);
});

it('does not credit the same period twice', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['last_active_at' => $now->copy()->subSeconds(600)]);
    $ore = Resource::factory()->create();
    Producer::factory()->create([
        'user_id' => $user->id,
        'resource_id' => $ore->id,
        'production_rate' => 1.0,
    ]);

    $service = app(PresenceService::class);
    $service->heartbeat($user, true, $now);
    $second = $service->heartbeat($user, true, $now);

    expect($second->gains)->toBe([])
        ->and(app(InventoryService::class)->quantity($user->id, $ore->id))->toEqualWithDelta(600.0, 0.0001);
});