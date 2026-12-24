<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'resource_id', 'level', 'production_rate', 'last_collected_at', 'producer_type_id',
    ];

    protected $casts = [
        'production_rate' => 'decimal:4',
        'last_collected_at' => 'datetime',
    ];

    public function resource() : BelongsTo 
    {
     return $this->belongsTo(Resource::class);   
    }

    public function user() : BelongsTo 
    {
        return $this->belongsTo(User::class);
    }
}

