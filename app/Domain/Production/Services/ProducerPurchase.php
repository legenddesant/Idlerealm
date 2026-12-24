<?php

namespace App\Domain\Production\Services;

use App\Domain\Presence\Services\PresenceService;
use App\Domain\Production\Exceptions\InsufficientCoinsException;
use App\Models\Producer;
use App\Models\ProducerType;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ProducerPurchase{
    public function __construct(
        private readonly PresenceService $presence,
    ) {}

    public function buy(User $user, ProducerType $type, CarbonInterface $now): Producer{
        return DB::transaction(function () use ($user, $type, $now) {

            $this->presence->heartbeat($user, true, $now);

            $charged = User::whereKey($user->id)
                ->where('coins', '>=', $type->price)
                ->decrement('coins', $type->price);

            if ($charged === 0) {
                throw new InsufficientCoinsException();
            }

            return Producer::create([
                'user_id' => $user->id,
                'resource_id' => $type->resource_id,
                'producer_type_id' => $type->id,
                'level' => 1,
                'production_rate' => $type->production_rate,
            ]);
        });
    }
}