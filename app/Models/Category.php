<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use LogsActivity;

    protected $table = "categories";
    protected $fillable = [
        'shop_id',
        'name',
        'description',
        'icon',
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
