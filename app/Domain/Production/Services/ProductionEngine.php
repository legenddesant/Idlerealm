<?php

namespace App\Domain\Production\Services;

use App\Models\Producer;
use Carbon\Carbon;

class ProductionEngine{
    public function calculateYieId(Producer $producer, Carbon $now): float
    {
        $lastCollected = $producer->last_collected_at ?? $producer->created_at;

        $secondsElapsed = $lastCollected->diffInSeconds($now);

        return round($producer->production_rate * $secondsElapsed, 4);
    }

    public function yieldFor(Producer $producer, int $seconds): float{
        return round((float) $producer->production_rate * $seconds, 4);
    }
}