<?php

namespace App\Domain\Production\Services;

use App\Domain\Inventory\Services\InventoryService;
use App\Models\User;

class ProductionSettlement{
    public function __construct(
        private readonly ProductionEngine $engine,
        private readonly InventoryService $inventory,
    )
    {}

    /**
     * @return array<int, array{resource_id: int, name: string, amount: float}>
     */
    public function preview(User $user, int $seconds): array{
        if ($seconds <= 0){
            return [];
        }

        $gains = [];

        foreach ($user->producers()->with('resource')->get() as $producer) {
            $amount = $this->engine->yieldFor($producer, $seconds);

            if ($amount <= 0){
                continue;
            }

            $id = $producer->resource_id;
            $gains[$id] ??= ['resource_id' => $id, 'name' => $producer->resource->name, 'amount' => 0.0];
            $gains[$id]['amount'] = round($gains[$id]['amount'] + $amount, 4);
        }

        return array_values($gains);
    }

    public function settle(User $user, int $seconds): array{
        $gains = $this->preview($user, $seconds);

        foreach ($gains as $gain) {
            $this->inventory->credit($user->id, $gain['resource_id'], $gain['amount']);
        }

        return $gains;
    }
}