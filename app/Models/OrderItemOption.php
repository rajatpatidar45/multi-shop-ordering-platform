<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItemOption extends Model
{
    protected $table = "order_item_options";
    protected $fillable = [
        'order_item_id',
        'option_group_name_snapshot',
        'option_value_name_snapshot',
        'text_value',
        'price_impact',
    ];

    public function orderItem()
    {

        return $this->belongsTo(OrderItem::class);
    }
}
