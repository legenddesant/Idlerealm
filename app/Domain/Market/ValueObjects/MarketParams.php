<?php

namespace App\Domain\Market\ValueObjects;

use InvalidArgumentException;

final readonly class MarketParams{
    public function __construct(
        public float $sellMinMult = 0.7,
        public float $sellMaxMult = 1.2,
        public float $buyMinMult = 1.2,
        public float $buyMaxMult = 1.5,
        public float $sellNorm = 100,
        public float $sellHeavy = 300,
        public float $poolFull = 1000,
    )
    {
        if($sellMinMult <= 0 || $sellMinMult > 1 || $sellMaxMult < 1) {
            throw new InvalidArgumentException('Коридор продажи должен включать опорную цену.');
        }

        if($buyMinMult > $buyMaxMult) {
            throw new InvalidArgumentException('Минимум цены покупки больше максимума.');
        }

        if($buyMinMult < $sellMaxMult) {
            throw new InvalidArgumentException('Покупка может быть дешевле продажи: возможен арбитраж.');
        }

        if($sellNorm <= 0 || $sellHeavy <= $sellNorm || $poolFull <= 0) {
            throw new InvalidArgumentException('Пороги заданы неверно.');
        }
    }
}