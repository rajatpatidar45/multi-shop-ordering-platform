<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;

class Order extends Model
{
    use LogsActivity;
    use SoftDeletes;
    protected static $recordEvents = ['updated'];
    protected $table = "orders";
    protected $fillable = [
        'shop_id',
        'order_number',
        'customer_name',
        'customer_email',
        'is_mail_verified_failed',
        'customer_phone',
        'pickup_date',
        'pickup_time',
        'pickup_info',
        'notes',
        'total_price',
        'status',
        'payment_provider',
        'payment_status',
        'payment_reference',
        'payment_response',
        'paid_at',
    ];

    protected $casts = [
        'is_mail_verified_failed' => 'boolean',
        'payment_response' => 'array',
        'paid_at' => 'datetime',
    ];

    public function shop() 
    { 
        return $this->belongsTo(Shop::class); 
    }
    public function items()
    { 
        return $this->hasMany(OrderItem::class);
    }

    public function canTransitionTo(string $nextStatus): bool
    {
        return OrderStatus::canTransition((string) $this->status, $nextStatus);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'status',
                'payment_provider',
                'payment_status',
                'payment_reference',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Order')
            ->setDescriptionForEvent(function (string $eventName) {
                return "Order: {$this->order_number} has been updated";
            });
    }

    public function shouldLogEvent(string $eventName): bool
    {
        if ($eventName === 'created') {
            return false;
        }

        if ($eventName !== 'updated') {
            return true;
        }

        return $this->wasChanged([
            'email',
            'status',
            'payment_status',
        ]);
    }


}
