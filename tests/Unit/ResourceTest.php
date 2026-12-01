<?php

use App\Models\Resource;

it('starts current price equal to base price on creation', function () {
    $resource = Resource::factory()->create([
        'base_price' => 100,
        'current_price' => null,
    ]);
    
    expect((float) $resource->current_price)->toBe(100.0);
});

it('calculates price corridor currectly', function () {
    $resource = Resource::factory()->create(['base_price' => 100]);

    expect((float) $resource->price_floor)->toBe(75.0)
    ->and((float) $resource->price_ceiling)->toBe(125.0);
});