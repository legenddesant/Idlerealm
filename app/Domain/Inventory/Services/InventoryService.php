<?php

namespace App\Domain\Inventory\Services;

use App\Models\Inventory;
use Illuminate\Support\Facades\DB;

class InventoryService{
    public function credit(int $userId, int $resourceId, float $amount): void{
        if ($amount <= 0){
            return;
        }

        DB::transaction(function () use ($userId, $resourceId, $amount) {

        DB::table('inventories')->insertOrIgnore([
            'user_id' => $userId,
            'resource_id' => $resourceId,
            'quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Inventory::where('user_id', $userId)
            ->where('resource_id', $resourceId)
            ->increment('quantity', $amount);
        });
    }

    public function quantity(int $userId, int $resourceId): float{
        return (float) Inventory::where('user_id', $userId)
            ->where('resource_id', $resourceId)
            ->value('quantity');
    }

    public function debit(int $userId, int $resourceId, float $amount): bool{
        if ($amount <= 0) {
            return false;
        }

        $affected = Inventory::where('user_id', $userId)
            ->where('resource_id', $resourceId)
            ->where('quantity', '>=', $amount)
            ->decrement('quantity', $amount);

        return $affected > 0;
    } 
}