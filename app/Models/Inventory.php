<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    protected $fillable = ['user_id', 'resource_id', 'quantity'];

    protected $casts = [
        'quantity' => 'decimal:4',
    ];

    public function user(): BelongsTo{
        return $this->belongsTo(User::class);
    }

    public function resource() : BelongsTo {
        return $this->belongsTo(Resource::class);
    }
}
