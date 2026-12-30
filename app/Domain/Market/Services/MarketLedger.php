<?php

namespace App\Domain\Market\Services;

use App\Domain\Market\Enums\TradeSide;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class MarketLedger{
    public const HOUR_BUCKETS = 60;
    public const DAY_BUCKETS = 1440;

    public function record(int $resourceId, TradeSide $side, float $quantity, CarbonInterface $now): void{
        if($quantity <= 0){
            return;
        }
        
        $bucket = $now->copy()->startOfMinute();

        DB::transaction(function () use ($resourceId, $side, $quantity, $bucket){

            DB::table('market_buckets')->insertOrIgnore([
                'resource_id' => $resourceId,
                'bucket_at' => $bucket,
            ]);

            DB::table('market_buckets')
                ->where('resource_id', $resourceId)
                ->where('bucket_at', $bucket)
                ->increment($side->value, $quantity);
        });
    }

    public function soldLastHour(int $resourceId, CarbonInterface $now): float{
        return $this->sums($resourceId, $now, self::HOUR_BUCKETS)['sold'];
    }

    public function pool(int $resourceId, CarbonInterface $now): float{
        $day = $this->sums($resourceId, $now, self::DAY_BUCKETS);

        return max(0.0, $day['sold'] - $day['bought']);
    }

    private function sums(int $resourceId, CarbonInterface $now, int $buckets): array{
        $since = $now->copy()->startOfMinute()->subMinutes($buckets - 1);

        $row = DB::table('market_buckets')
            ->where('resource_id', $resourceId)
            ->where('bucket_at', '>=', $since)
            ->selectRaw('COALESCE(SUM(sold), 0) AS sold, COALESCE(SUM(bought), 0) AS bought')
            ->first();
        
        return ['sold' => (float) $row->sold, 'bought' => (float) $row->bought];
    }
}