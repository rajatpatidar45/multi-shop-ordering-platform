<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = "categories";
    protected $fillable = [
        'shop_id',
        'name',
        'slug',
        'sort_order',
        'is_active'
    ];

    public function shop() 
    { 
        return $this->belongsTo(Shop::class); 
    }
    
    public function category() 
    { 
        return $this->belongsTo(Category::class); 
    }

    public function Subcategory() 
    { 
        return $this->belongsTo(SubCategory::class); 
    }

    public function products() 
    { 
        return $this->hasMany(Product::class);
    }
}
