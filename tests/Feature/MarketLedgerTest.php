<?php

use App\Domain\Market\Enums\TradeSide;
use App\Domain\Market\Services\MarketLedger;
use App\Models\Resource;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

it('accumulates trades of the same minute into one bucket', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 10);
    $wood = Resource::factory()->create();
    $ledger = app(MarketLedger::class);

    $ledger->record($wood->id, TradeSide::Sell, 30, $now);
    $ledger->record($wood->id, TradeSide::Sell, 20, $now->copy()->addSeconds(40));

    expect(DB::table('market_buckets')->count())->toBe(1)
        ->and($ledger->soldLastHour($wood->id, $now))->toEqualWithDelta(50.0, 0.0001);
});

it('counts the last 60 minute buckets including the current one', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 30);
    $wood = Resource::factory()->create();
    $ledger = app(MarketLedger::class);

    $ledger->record($wood->id, TradeSide::Sell, 100, Carbon::create(2026, 1, 1, 11, 0, 30));
    $ledger->record($wood->id, TradeSide::Sell, 7, Carbon::create(2026, 1, 1, 11, 1, 0));
    $ledger->record($wood->id, TradeSide::Sell, 3, $now);

    expect($ledger->soldLastHour($wood->id, $now))->toEqualWithDelta(10.0, 0.0001);
});

it('keeps resource separate', function () {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $wood = Resource::factory()->create();
    $ore = Resource::factory()->create();
    $ledger = app(MarketLedger::class);

    $ledger->record($wood->id, TradeSide::Sell, 40, $now);

    expect($ledger->soldLastHour($wood->id, $now))->toEqualWithDelta(40.0, 0.0001) 
        ->and($ledger->soldLastHour($ore->id, $now))->toEqualWithDelta(0.0, 0.0001);
});

it('computes the pool as sold minus bought ove 24 hours and never below zero', function() {
    $now = Carbon::create(2026, 1, 2, 12, 0, 0);
    $wood = Resource::factory()->create();
    $ledger = app(MarketLedger::class);

    $ledger->record($wood->id, TradeSide::Sell, 500, $now->copy()->subHours(5));
    $ledger->record($wood->id, TradeSide::Sell, 900, $now->copy()->subHours(25));
    $ledger->record($wood->id, TradeSide::Buy, 200, $now->copy()->subHour());

    expect($ledger->pool($wood->id, $now))->toEqualWithDelta(300.0, 0.0001);

    $ledger->record($wood->id, TradeSide::Buy, 1000, $now);

    expect($ledger->pool($wood->id, $now))->toEqualWithDelta(0.0, 0.0001);
});

it('ignores zero and negative quantities', function () {
    $now = Carbon::create(2026, 1, 2, 12, 0, 0);
    $wood = Resource::factory()->create();
    $ledger = app(MarketLedger::class);

    $ledger->record($wood->id, TradeSide::Sell, 0, $now);
    $ledger->record($wood->id, TradeSide::Buy, -5, $now);

    expect(DB::table('market_buckets')->count())->toBe(0);
});