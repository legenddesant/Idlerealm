<?php

namespace App\Domain\Market\Services;

use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Market\Enums\TradeSide;
use App\Domain\Market\Exceptions\InsufficientStockException;
use App\Domain\Market\ValueObjects\MarketParams;
use App\Domain\Presence\Services\PresenceService;
use App\Domain\Production\Exceptions\InsufficientCoinsException;
use App\Models\Resource;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MarketTrading
{
    
    public function __construct(
        private readonly PresenceService $presence,
        private readonly InventoryService $inventory,
        private readonly MarketLedger $ledger,
        private readonly MarketPricing $pricing,
    )
    {}

    public function sell(User $user, Resource $resource, float $quantity, CarbonInterface $now): float {
        return DB::transaction(function () use ($user, $resource, $quantity, $now) {

            $this->presence->heartbeat($user, true, $now);

            $price = $this->pricing->sellPrice(
                (float) $resource->base_price,
                $this->ledger->soldLastHour($resource->id, $now),
                new MarketParams(),
            );

            if(! $this->inventory->debit($user->id, $resource->id, $quantity)) {
                throw new InsufficientStockException();
            }

            $earned = round($quantity * $price, 4);

            User::whereKey($user->id)->increment('coins', $earned);

            $this->ledger->record($resource->id, TradeSide::Sell, $quantity, $now);

            return $earned;
        });
    }

    public function buy(User $user, Resource $resource, float $quantity, CarbonInterface $now): float{
        if ($quantity <= 0){
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($user, $resource, $quantity, $now){
            $this->presence->heartbeat($user, true, $now);

            $costUnit = $this->pricing->buyPrice(
                (float) $resource->base_price,
                $this->ledger->pool($resource->id, $now),
                new MarketParams(),
           );

           $allCost = round($quantity * $costUnit, 4);

           $charged = User::whereKey($user->id)
            ->where('coins', '>=', $allCost)
            ->decrement('coins', $allCost);

            if($charged === 0) {
                throw new InsufficientCoinsException();
            }

            $this->inventory->credit($user->id, $resource->id, $quantity);

            $this->ledger->record($resource->id, TradeSide::Buy, $quantity, $now);

            return $allCost;
        });
    }
}