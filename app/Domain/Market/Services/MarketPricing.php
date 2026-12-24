<?php

namespace App\Domain\Market\Services;

use App\Domain\Market\ValueObjects\MarketParams;

class MarketPricing{
    public function sellprice(float $basePrice, float $soldPerHour, MarketParams $p): float{
        $sold = max(0.0, $soldPerHour);

        if($sold <= $p->sellNorm) {
            $mult = $this->lerp($p->sellMaxMult, 1.0, $sold / $p->sellNorm);
        }else {
            $t = min(1.0, ($sold - $p->sellNorm) / ($p->sellHeavy - $p->sellNorm));
            $mult = $this->lerp(1.0, $p->sellMinMult, $t);
        }
        return round($basePrice * $mult, 4);
    }

    public function buyPrice(float $basePrice, float $pool, MarketParams $p): float{
        $t = min(1.0, max(0.0, $pool) / $p->poolFull);

        return round($basePrice * $this->lerp($p->buyMaxMult, $p->buyMinMult, $t), 4);
    }

    private function lerp(float $from, float $to, float $t): float{
        return $from + ($to - $from) * $t;
    }
}