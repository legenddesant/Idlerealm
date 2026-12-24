<?php

use App\Domain\Market\Services\MarketPricing;
use App\Domain\Market\ValueObjects\MarketParams;

it('prices the sell side along the hourly sales curve', function (float $sold, float $expected){
    $price = (new MarketPricing())->sellPrice(10, $sold, new MarketParams());

    expect($price)->toEqualWithDelta($expected, 0.0001);
})->with([
    'nobody sells' => [0, 12.0],
    'half of the norm' => [50, 11.0],
    'norm' => [100, 10.0],
    'twice the norm' => [200, 8.5],
    'heavy' => [300, 7.0],
    'far beyond heavy' => [5000, 7.0],
    'negative is zero' => [-10, 12.0],
]);

it('prices the buy side along the market stock curve', function (float $pool, float $expected){
    $price = (new MarketPricing())->buyPrice(10, $pool, new MarketParams());

    expect($price)->toEqualWithDelta($expected, 0.0001);
})->with([
    'empty market' => [0, 15.0],
    'quater full' => [250, 14.25],
    'half full' => [500, 13.5],
    'full' => [1000, 12.0],
    'overstocked' => [9999, 12.0],
    'negative pool' => [-5, 15.0],
]);

it('never lets a player profit from selling and buying back', function () {
    $pricing = new MarketPricing();
    $params = new MarketParams();

    foreach (range(0, 600, 25) as $sold) {
        foreach (range(0, 2000, 100) as $pool) {
            $sell = $pricing->sellprice(10, $sold, $params);
            $buy = $pricing->buyPrice(10, $pool, $params);

            expect($buy)->toBeGreaterThanOrEqual($sell);
        }
    }
});

it('rejects invalid market params', function (array $args) {
    new MarketParams(...$args);
})->with([
    'arbitage: buy floor below sell celing' => [['sellMaxMult' => 1.3, 'buyMinMult' => 1.2]],
    'buy min above buy max' => [['buyMinMult' => 1.6, 'buyMaxMult' => 1.5]],
    'heavy not above norm' => [['sellNorm' => 300, 'sellHeavy' => 300]],
    'sell ceiling below base' => [['sellMaxMult' => 0.9]],
])->throws(InvalidArgumentException::class);
