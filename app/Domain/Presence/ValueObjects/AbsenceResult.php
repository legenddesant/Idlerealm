<?php

namespace App\Domain\Presence\ValueObjects;

final  readonly class AbsenceResult
{
    public function __construct(
        public int $awaySeconds,
        public int $creditedSeconds,
        public bool $wasAway,
        public bool $capped,
    )
    {    }
}