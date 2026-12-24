<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProducerType extends Model
{
    /** @use HasFactory<\Database\Factories\ProducerTypeFactory> */
    use HasFactory;

    protected $fillable = ['resource_id', 'name', 'slug', 'price', 'production_rate'];

    protected $casts = [
        'price'  => 'decimal:4',
        'production_rate' => 'decimal:4',
    ];

    public function resource(): BelongsTo{
        return $this->belongsTo(Resource::class);
    }
    
}
