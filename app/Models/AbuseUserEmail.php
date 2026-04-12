<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbuseUserEmail extends Model
{
    protected $table = 'abuse_user_emails';

    protected $fillable = [
        'shop_id',
        'email',
        'non_stripe_order_count',
        'last_alert_order_count',
        'first_flagged_at',
        'last_alerted_at',
        'last_order_at',
        'is_blocked',
        'blocked_at',
        'blocked_by_user_id',
    ];

    protected $casts = [
        'is_blocked' => 'boolean',
        'first_flagged_at' => 'datetime',
        'last_alerted_at' => 'datetime',
        'last_order_at' => 'datetime',
        'blocked_at' => 'datetime',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function blockedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by_user_id');
    }
}
