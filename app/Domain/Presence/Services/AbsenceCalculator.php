<?php

namespace App\Domain\Presence\Services;

use App\Domain\Presence\ValueObjects\AbsenceResult;
use Carbon\CarbonInterface;

class AbsenceCalculator {
    public function __construct(
        private readonly int $inactivityThreshold,
        private readonly int $cap,
    )
    {}

    public function calculate(?CarbonInterface $lastActiveAt, CarbonInterface $now): AbsenceResult
    {
        if ($lastActiveAt === null) {
            return new AbsenceResult(0,0, false, false);
        }

        $away = max(0, $now->getTimestamp() - $lastActiveAt->getTimestamp());

        return new AbsenceResult(
            awaySeconds: $away,
            creditedSeconds: min($away, $this->cap),
            wasAway: $away >= $this->inactivityThreshold,
            capped: $away > $this->cap,
        );
    }

    public function secondsUntilCap(int $creditedSeconds): int{
        return max(0, $this->cap - $creditedSeconds);
    }
}