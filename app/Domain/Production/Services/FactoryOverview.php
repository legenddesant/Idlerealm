<?php

namespace App\Domain\Production\Services;

use App\Domain\Presence\Services\AbsenceCalculator;
use App\Models\User;
use Carbon\CarbonInterface;

class FactoryOverview{
    public function __construct(
        private readonly AbsenceCalculator $absence,
        private readonly ProductionSettlement $settlement,
    )
    {}

    public function snapshot(User $user, CarbonInterface $now): array{
        $result = $this->absence->calculate($user->last_active_at, $now);

        $pending = collect($this->settlement->preview($user, $result->creditedSeconds))->keyBy('resource_id');

        $rates = collect($this->settlement->preview($user, 1))->keyBy('resource_id');

        $stock = $user->inventories()->with('resource')->get()->keyBy('resource_id');

        $resources = $stock->keys()
            ->merge($rates->keys())
            ->unique()
            ->map(function ($id) use ($stock, $rates, $pending){
                $inventory = $stock->get($id);

                return [
                    'resource_id' => (int) $id,
                    'name' => $inventory?->resource->name ?? $rates->get($id)['name'],
                    'quantity' => (float) ($inventory?->quantity ?? 0) + (float) ($pending->get($id)['amount'] ?? 0),
                    'rate' => (float) ($rates->get($id)['amount'] ?? 0),
                ];
            })
            ->values()
            ->all();

        return [
            'resources' => $resources,
            'seconds_until_cap' => $this->absence->secondsUntilCap($result->creditedSeconds),
            'cap_seconds' => $this->absence->secondsUntilCap(0),
        ];
    }
}