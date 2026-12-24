<?php

use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Production\Exceptions\InsufficientCoinsException;
use App\Domain\Production\Services\ProducerPurchase;
use App\Models\Producer;
use App\Models\ProducerType;
use App\Models\Resource;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    config(['game.presence.inactivity_threshold' => 90, 'game.presence.offline_cap' => 3600]);
});

it('charges the fixed price and creates a producer', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['coins' => 500]);
    $type = ProducerType::factory()->create(['price' => 100, 'production_rate' => 0.5]);

    $producer = app(ProducerPurchase::class)->buy($user, $type, $now);

    expect((float) $user->fresh()->coins)->toEqualWithDelta(400.0, 0.0001)
        ->and($producer->user_id)->toBe($user->id)
        ->and($producer->producer_type_id)->toBe($type->id)
        ->and((float) $producer->production_rate)->toEqualWithDelta(0.5, 0.0001);
});

it('refuses when the player cannot afford it and changes nothing', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['coins' => 50]);
    $type = ProducerType::factory()->create(['price' => 100]);

    expect(fn () => app(ProducerPurchase::class)->buy($user, $type, $now))
        ->toThrow(InsufficientCoinsException::class);

    expect(Producer::count())->toBe(0)
        ->and((float) $user->fresh()->coins)->toEqualWithDelta(50.0, 0.0001);
});

it('settles production at the old rate before the new producer starts', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create([
        'coins' => 1000,
        'last_active_at' => $now->copy()->subSeconds(600),
    ]);
    $ore = Resource::factory()->create();
    Producer::factory()->create(['user_id' => $user->id, 'resource_id' => $ore->id, 'production_rate' => 1.0]);
    $type = ProducerType::factory()->create(['resource_id' => $ore->id, 'price' => 100, 'production_rate' => 2.0]);

    app(ProducerPurchase::class)->buy($user, $type, $now);

    expect(app(InventoryService::class)->quantity($user->id, $ore->id))->toEqualWithDelta(600.0, 0.0001)
        ->and($user->fresh()->last_active_at->equalTo($now))->toBeTrue();
});

it('charges the same price for every purchase', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['coins' => 1000]);
    $type = ProducerType::factory()->create(['price' => 100]);
    $service = app(ProducerPurchase::class);

    $service->buy($user, $type, $now);
    $service->buy($user, $type, $now);
    $service->buy($user, $type, $now);
    
    expect((float) $user->fresh()->coins)->toEqualWithDelta(700.0, 0.0001)
        ->and(Producer::count())->toBe(3);
});