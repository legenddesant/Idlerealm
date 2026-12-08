<?php

use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Production\Services\FactoryOverview;
use App\Models\Producer;
use App\Models\Resource;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    config(['game.presence.inactivity_threshold' => 90, 'game.presence.offline_cap' => 3600]);
});

it('adds pending production to the stored quantity', function () {
    $now =  Carbon::create(2026, 1, 1, 12,  0, 0);
    $user = User::factory()->create(['last_active_at' => $now->copy()->subSeconds(600)]);
    $ore = Resource::factory()->create(['name' => 'Руда']);
    Producer::factory()->create(['user_id' => $user->id, 'resource_id' => $ore->id, 'production_rate' => 0.5]);
    app(InventoryService::class)->credit($user->id, $ore->id, 100);

    $snapshot = app(FactoryOverview::class)->snapshot($user, $now);

    expect($snapshot['resources'])->toHaveCount(1)
        ->and($snapshot['resources'][0]['quantity'])->toEqualWithDelta(400.0, 0.0001)
        ->and($snapshot['resources'][0]['rate'])->toEqualWithDelta(0.5, 0.0001)
        ->and($snapshot['seconds_until_cap'])->toBe(3000);
});

it('caps pending production and reports no time left', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['last_active_at' => $now->copy()->subHours(2)]);
    $ore = Resource::factory()->create();
    Producer::factory()->create(['user_id' => $user->id, 'resource_id' => $ore->id, 'production_rate' => 0.5]);

    $snapshot = app(FactoryOverview::class)->snapshot($user, $now);

    expect($snapshot['resources'][0]['quantity'])->toEqualWithDelta(1800.0, 0.0001)
        ->and($snapshot['seconds_until_cap'])->toBe(0);
});

it('shows stock without pending production for a player who never acted', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0,);
    $user = User::factory()->create();
    $ore = Resource::factory()->create();
    app(InventoryService::class)->credit($user->id, $ore->id, 50);

    $snapshot = app(FactoryOverview::class)->snapshot($user, $now);

    expect($snapshot['resources'][0]['quantity'])->toEqualWithDelta(50.0, 0.0001)
        ->and($snapshot['seconds_until_cap'])->toBe(3600);
});