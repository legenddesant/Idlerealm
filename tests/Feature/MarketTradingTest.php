<?php

use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Market\Enums\TradeSide;
use App\Domain\Market\Exceptions\InsufficientStockException;
use App\Domain\Market\Services\MarketLedger;
use App\Domain\Market\Services\MarketTrading;
use App\Domain\Production\Exceptions\InsufficientCoinsException;
use App\Models\Producer;
use App\Models\Resource;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;


beforeEach(function () {
    config(['game.presence.inactivity_threshold' => 90, 'game.presence.offline_cap' => 3600]);
});
 // sell unit
it('sells at the current price and pays coins', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0,);
    $user = User::factory()->create(['coins' => 0]);
    $wood = Resource::factory()->create(['base_price' => 10]);
    app(InventoryService::class)->credit($user->id, $wood->id, 50);

    $earned = app(MarketTrading::class)->sell($user, $wood, 10, $now);

    expect($earned)->toEqualWithDelta(120.0, 0.0001)
        ->and((float) $user->fresh()->coins)->toEqualWithDelta(120.0, 0.0001)
        ->and(app(InventoryService::class)->quantity($user->id, $wood->id))->toEqualWithDelta(40.0, 0.0001)
        ->and(app(MarketLedger::class)->soldLastHour($wood->id, $now))->toEqualwithDelta(10.0, 0.0001);
});

it('prices the whole batch at the price before the sale', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create();
    $wood = Resource::factory()->create(['base_price' => 10]);
    app(InventoryService::class)->credit($user->id, $wood->id, 500);
    app(MarketLedger::class)->record($wood->id, TradeSide::Sell, 100, $now);

    $earned = app(MarketTrading::class)->sell($user, $wood, 200, $now);

    expect($earned)->toEqualWithDelta(2000.0, 0.0001);
});

it('refuses to sell more than the player has and changes nothing', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['coins' => 5]);
    $wood = Resource::factory()->create(['base_price' => 10]);
    app(InventoryService::class)->credit($user->id, $wood->id, 10);

    expect(fn () => app(MarketTrading::class)->sell($user, $wood, 11, $now))
        ->toThrow(InsufficientStockException::class);

    expect((float) $user->fresh()->coins)->toEqualWithDelta(5.0, 0.0001)
        ->and(app(InventoryService::class)->quantity($user->id, $wood->id))->toEqualWithDelta(10.0, 0.0001)
        ->and(app(MarketLedger::class)->soldLastHour($wood->id, $now))->toEqualWithDelta(0.0, 0.0001);
}); 

it('lets the player sell what was just produced', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['last_active_at' => $now->copy()->subSeconds(600)]);
    $wood = Resource::factory()->create(['base_price' => 10]);
    Producer::factory()->create(['user_id' => $user->id, 'resource_id' => $wood->id, 'production_rate' => 1.0]);

    $earned = app(MarketTrading::class)->sell($user, $wood, 600, $now);

    expect($earned)->toEqualWithDelta(7200.0, 0.0001);
});
// buy unit

it('buys at the price for an empty market and delivers the goods', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['coins' => 1000]);
    $wood = Resource::factory()->create(['base_price' => 10]);

    $paid = app(MarketTrading::class)->buy($user, $wood, 10, $now);

    expect($paid)->toEqualWithDelta(150.0, 0.0001)
        ->and((float) $user->fresh()->coins)->toEqualWithDelta(850.0, 0.0001)
        ->and(app(InventoryService::class)->quantity($user->id, $wood->id))->toEqualWithDelta(10.0, 0.0001);
});

it('prices the whole purchase at the price before it', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['coins' => 100000]);
    $wood = Resource::factory()->create(['base_price' => 10]);
    app(MarketLedger::class)->record($wood->id, TradeSide::Sell, 1000, $now);

    $paid = app(MarketTrading::class)->buy($user, $wood, 500, $now);

    expect($paid)->toEqualWithDelta(6000.0, 0.0001);
});

it('refuses when the player cannot afford it and changes nothing', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['coins' => 100]);
    $wood = Resource::factory()->create(['base_price' => 10]);

    expect(fn () => app(MarketTrading::class)->buy($user, $wood, 10, $now))
        ->toThrow(InsufficientCoinsException::class);

    expect((float) $user->fresh()->coins)->toEqualWithDelta(100.0, 0.0001)
    ->and(app(InventoryService::class)->quantity($user->id, $wood->id))->toEqualWithDelta(0.0, 0.0001)
    ->and(DB::table('market_buckets')->count())->toBe(0);
});

it('never lets a player profit from selling and buying back', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['coins' => 5000]);
    $wood = Resource::factory()->create(['base_price' => 10]);
    app(InventoryService::class)->credit($user->id, $wood->id, 100);
    $trading = app(MarketTrading::class);

    $trading->sell($user, $wood, 100, $now);
    $trading->buy($user, $wood, 100, $now);

    expect((float) $user->fresh()->coins)->toBeLessThanOrEqual(5000.0)
        ->and(app(InventoryService::class)->quantity($user->id, $wood->id))->toEqualWithDelta(100.0, 0.0001);
});

it('does not pay out coins for a negative quantity', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $user = User::factory()->create(['coins' => 100]);
    $wood =  Resource::factory()->create(['base_price' => 10]);

    expect(fn () => app(MarketTrading::class)->buy($user, $wood, -10, $now))
        ->toThrow(InvalidArgumentException::class);

    expect((float) $user->fresh()->coins)->toEqualWithDelta(100.0, 0.0001);
});
