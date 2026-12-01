<?php

use App\Domain\Inventory\Services\InventoryService;
use App\Models\Inventory;
use App\Models\Resource;
use App\Models\User;

it('creates an inventory row on the firts credit', function () {
    $user = User::factory()->create();
    $resource = Resource::factory()->create();
    $service = app(InventoryService::class);

    $service->credit($user->id, $resource->id, 20.5);

    expect($service->quantity($user->id, $resource->id))->toEqualWithDelta(20.5, 0.0001);
});

it('accumulates repeated credits in a single row', function () {
    $user = User::factory()->create();
    $resource = Resource::factory()->create();
    $service = app(InventoryService::class);

    $service->credit($user->id, $resource->id, 10);
    $service->credit($user->id, $resource->id, 5.25);

    expect($service->quantity($user->id, $resource->id))->toEqualWithDelta(15.25, 0.0001)
        ->and(Inventory::count())->toBe(1);
});

it('keeps different players separate', function (){
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $resource = Resource::factory()->create();
    $service = app(InventoryService::class);

    $service->credit($alice->id, $resource->id, 7);

    expect($service->quantity($alice->id, $resource->id))->toEqualWithDelta(7.0, 0.0001)
        ->and($service->quantity($bob->id, $resource->id))->toEqualWithDelta(0.0, 0.0001);
});

it('ignores zero and negative amounts', function () {
    $user = User::factory()->create();
    $resource = Resource::factory()->create();
    $service = app(InventoryService::class);

    $service->credit($user->id, $resource->id, 0);
    $service->credit($user->id, $resource->id, -5);

    expect(Inventory::count())->toBe(0);
});