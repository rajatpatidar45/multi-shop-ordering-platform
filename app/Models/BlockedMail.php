<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedMail extends Model
{
    protected $fillable = [
        'shop_id',
        'email',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function setEmailAttribute(mixed $value): void
    {
        $this->attributes['email'] = strtolower(trim((string) $value));
    }
}

