<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use LogsActivity;

    protected $table = "orders";
    protected $fillable = [
        'shop_id',
        'order_number',
        'customer_name',
        'customer_email',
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

    protected function activityLogIgnoredAttributes(): array
    {
        return ['updated_at', 'payment_response'];
    }

    public function canTransitionTo(string $nextStatus): bool
    {
        return OrderStatus::canTransition((string) $this->status, $nextStatus);
    }
}
