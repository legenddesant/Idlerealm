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

it('debits the requested amount', function () {
    $user = User::factory()->create();
    $resource = Resource::factory()->create();
    $service = app(InventoryService::class);
    $service->credit($user->id, $resource->id, 100);

    $result = $service->debit($user->id, $resource->id, 30);

    expect($result)->toBeTrue()
        ->and($service->quantity($user->id, $resource->id))->toEqualWithDelta(70.0, 0.0001);
});

it('refuses to debit more than the player has and changes nothing', function () {
    $user = User::factory()->create();
    $resource = Resource::factory()->create();
    $service = app(InventoryService::class);
    $service->credit($user->id, $resource->id, 10);

    $result = $service->debit($user->id, $resource->id, 10.5);

    expect($result)->toBeFalse()
        ->and($service->quantity($user->id, $resource->id))->toEqualWithDelta(10.0, 0.0001);
});

it('can debit the whole stock down to exactly zero', function () {
    $user = User::factory()->create();
    $resource = Resource::factory()->create();
    
    expect(app(InventoryService::class)->debit($user->id, $resource->id, 1))->toBeFalse()
        ->and(Inventory::count())->toBe(0);
});

it('does not turn a negative debit into a free credit', function () {
    $user = User::factory()->create();
    $resource = Resource::factory()->create();
    $service = app(InventoryService::class);
    $service->credit($user->id, $resource->id, 10);

    expect($service->debit($user->id, $resource->id, -5))->toBeFalse()
        ->and($service->debit($user->id, $resource->id, 0))->toBeFalse()
        ->and($service->quantity($user->id, $resource->id))->toEqualWithDelta(10.0, 0.0001);
});

it('refuses when the player has no inventory row and creates none', function () {
    $user = User::factory()->create();
    $resource = Resource::factory()->create();

    expect(app(InventoryService::class)->debit($user->id, $resource->id, 1))->toBeFalse()
        ->and(Inventory::count())->toBe(0);
});