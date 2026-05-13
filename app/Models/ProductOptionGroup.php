<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\LogsActivity;

class ProductOptionGroup extends Model
{
    use LogsActivity;

    protected $table = "product_option_groups";
    protected $fillable = [
        'shop_id',
        'product_id',
        'name',
        'type',
        'is_required',
        'sort_order',
    ];

    public function shop()
    {    
         return $this->belongsTo(Shop::class);
    }   

    public function product()
    {        
        return $this->belongsTo(Product::class);
    }

    public function values() 
    { 
        return $this->hasMany(ProductOptionValue::class,'option_group_id'); 
    }
}
