<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\LogsActivity;

class ProductOptionValue extends Model
{
    use LogsActivity;
    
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
