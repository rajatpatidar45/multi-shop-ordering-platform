<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedEmailVerification extends Model
{
    protected $fillable = [
        'shop_id',
        'email',
        'domain',
        'source',
        'reason',
        'response_payload',
    ];

    protected $casts = [
        'response_payload' => 'array',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}

