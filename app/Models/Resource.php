<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Resource extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'base_price', 'current_price',
        'sensitivity_k', 'supply_pool', 'demand_pool',
    ];

    protected $casts = [
        'base_price' => 'decimal:4',
        'current_price' => 'decimal:4',
        'sensitivity_k' => 'decimal:4',
        'supply_pool' => 'decimal:4',
        'demand_pool' => 'decimal:4',
    ];

    protected function priceFloor(): Attribute
    {
        return Attribute::make(
            get: fn () => round($this->base_price * 0.75, 4),
        );
    }

    protected function priceCeiling(): Attribute
    {
        return Attribute::make(
            get: fn() => round($this->base_price * 1.25, 4),
        );
    }

    protected static function booted(): void
    {
        static::creating(function (Resource $resource){
            if (! $resource->current_price){
                $resource->current_price = $resource->base_price;
            }
        });

    }
}   
