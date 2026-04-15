<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $table = "order_items";
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name_snapshot',
        'product_type_snapshot',
        'base_price',
        'quantity',
        'rent_start_date',
        'rent_end_date',
        'line_total',
    ];

    protected $casts = [
        'rent_start_date' => 'date',
        'rent_end_date' => 'date',
    ];

    public function order() { 
        return $this->belongsTo(Order::class);
    }

    public function product() { 
        return $this->belongsTo(Product::class); 
    }

    public function options() { 
        return $this->hasMany(OrderItemOption::class);
    }

    protected function isRental(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => strtolower((string) $this->product_type_snapshot) === Product::TYPE_RENT
        );
    }
}
