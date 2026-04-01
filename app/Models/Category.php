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
    
    public function subcategories()
    {
        return $this->hasMany(SubCategory::class);
    }
}
