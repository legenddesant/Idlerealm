<?php

use App\Domain\Production\Services\ProductionEngine;
use App\Models\Producer;
use Carbon\Carbon;

it('calculates correct yield based on elapsed time', function () {
    $now = Carbon::create(2026, 1 , 1, 12, 0, 0);

    $producer = Producer::factory()->create([
        'production_rate' => 2.0,
        'last_collected_at' => $now->copy()->subSeconds(10),
    ]);
    
    $engine = new ProductionEngine();
    $yield = $engine->calculateYieId($producer, $now);

    expect($yield)->toBe(20.0);
});

it('returns zero yield if just collected', function () {
    $now = Carbon::create(2026, 1 , 1, 12, 0, 0);

    $producer = Producer::factory()->create([
        'production_rate' => 5.0,
        'last_collected_at' => $now->copy(),
    ]);

    $engine = new ProductionEngine();
    $yield = $engine->calculateYieId($producer, $now);

    expect($yield)->toBe(0.0);
});
