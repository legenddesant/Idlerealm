<?php

namespace App\Domain\Market\Enums;

enum TradeSide: string{
    case Sell = "sold";
    case Buy = "bought";
}