<?php

use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Production\Services\ProductionSettlement;
use App\Models\Producer;
use App\Models\Resource;
use App\Models\User;

it('credit production for the given number of seconds', function () {
    $user = User::factory()->create();
    $ore = Resource::factory()->create(['name' => 'Руда']);
    Producer::factory()->create([
        'user_id' => $user->id,
        'resource_id' => $ore->id,
        'production_rate' => 2.0,
    ]);

    $gains = app(ProductionSettlement::class)->settle($user, 10);

    expect($gains)->toHaveCount(1)
        ->and($gains[0]['name'])->toBe('Руда')
        ->and($gains[0]['amount'])->toEqualWithDelta(20.0, 0.0001)
        ->and(app(InventoryService::class)->quantity($user->id, $ore->id))->toEqualWithDelta(20.0, 0.0001);
});

it('sums several producers of the same resource', function () {
    $user = User::factory()->create();
    $ore = Resource::factory()->create();
    Producer::factory()->count(2)->create([
        'user_id' => $user->id,
        'resource_id' => $ore->id,
        'production_rate' => 1.5,
    ]);

    $gains = app(ProductionSettlement::class)->settle($user, 10);

    expect($gains)->toHaveCount(1)
        ->and($gains[0]['amount'])->toEqualWithDelta(30.0, 0.0001);
});

it('credits nothing for zero seconds', function () {
    $user = User::factory()->create();
    Producer::factory()->create(['user_id' => $user->id]);

    expect(app(ProductionSettlement::class)->settle($user, 0))->toBe([]);
});