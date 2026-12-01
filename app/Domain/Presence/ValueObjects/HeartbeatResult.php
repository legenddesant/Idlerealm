<?php

namespace App\Domain\Presence\ValueObjects;

final readonly class HeartbeatResult{
    /**
    * @param array<int, array{resource_id: int, name: string, amount: float}> $gains
    */
    public function __construct(
        public AbsenceResult $absence,
        public array $gains,
    )
    {}
}