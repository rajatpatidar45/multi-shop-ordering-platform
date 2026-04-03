<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = "products";
    protected $fillable = [
        'shop_id',
        'subcategory_id',
        'name',
        'price',
        'short_description',
        'content',
        'image',
        'pickup_start_date',
        'pickup_end_date',
        'sort_order',
        'is_active',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
 
    public function subCategory()
    {
        return $this->belongsTo(SubCategory::class, 'subcategory_id');
    }

    public function optionGroups()
    {
        return $this->hasMany(ProductOptionGroup::class);
    }
}
