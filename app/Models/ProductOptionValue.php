<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOptionValue extends Model
{
    
    protected $table = "product_option_values";
    protected $fillable = [
        'shop_id',
        'option_group_id',
        'name',
        'price_impact',
        'sort_order',
    ];

    public function shop()
    {    
        return $this->belongsTo(Shop::class);
    }   

    public function optionGroup() 
    { 
        return $this->belongsTo(ProductOptionGroup::class,'option_group_id'); 
    }
}
