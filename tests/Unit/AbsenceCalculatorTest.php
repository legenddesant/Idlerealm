<?php

use App\Domain\Presence\Services\AbsenceCalculator;
use Carbon\Carbon;

it('flags absence starting from the inactivity threshold', function (int $away, bool $expected) {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $calculator = new AbsenceCalculator(90, 3600);

    $result = $calculator->calculate($now->copy()->subSeconds($away), $now);
    expect($result->wasAway)->toBe($expected);

})->with([
    'page reload' => [5, false],
    'one second before' => [89, false],
    'exactly threshold' => [90, true],
    'ten minutes' => [650, true],
]);

it('caps credited seconds at the limit', function (int $away, int $credited, bool $capped) {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $calculator = new AbsenceCalculator(90, 3600);

    $result = $calculator->calculate($now->copy()->subSeconds($away), $now);
    expect($result->creditedSeconds)->toBe($credited)
        ->and($result->capped)->toBe($capped);
})->with([
    'just under cap' => [3599, 3599, false],
    'exactly cap' => [3600, 3600, false],
    'one over cap' => [3601, 3600, true],
    'ten hours' => [36000, 3600, true],
]);

it('returns no absence for a player who never acted', function () {
    $calculator = new AbsenceCalculator(90, 3600);

    $result = $calculator->calculate(null, Carbon::now());

    expect($result->awaySeconds)->toBe(0)
        ->and($result->wasAway)->toBeFalse();
});

it('ignores a last action that is in the future', function() {
    $now = Carbon::create(2026, 1, 1, 12, 0, 0);
    $calculator = new AbsenceCalculator(90,3600);

    $result = $calculator->calculate($now->copy()->addSeconds(30), $now);

    expect($result->awaySeconds)->toBe(0);
});

it('reports remaining secods unti the cap', function (int $credited, int $expected) {
    $calculator = new AbsenceCalculator(90, 3600);

    expect($calculator->secondsUntilCap($credited))->toBe($expected);
})->with([
    'nothing credited' => [0, 3600],
    'ten minutes' => [600, 3000],
    'exactly cap' => [3600, 0],
    'never negative' => [5000, 0],
]);