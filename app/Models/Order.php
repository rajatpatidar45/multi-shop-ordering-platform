<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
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
    ];

    public function shop() 
    { 
        return $this->belongsTo(Shop::class); 
    }
    public function items()
    { 
        return $this->hasMany(OrderItem::class);
    }
}
