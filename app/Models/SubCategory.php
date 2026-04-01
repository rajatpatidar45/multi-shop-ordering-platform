<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubCategory extends Model
{
    protected $table = "subcategories";
    protected $fillable = [
        'category_id',
        'shop_id',
        'name',
        'sort_order',
        'is_active'
    ];

    public function category()
    {        
        return $this->belongsTo(Category::class);
    }   
    
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'subcategory_id');
    }

}
