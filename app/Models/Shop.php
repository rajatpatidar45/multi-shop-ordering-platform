<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shop extends Model
{
    protected $table = "shops";
    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'address',
        'hero_banner',
        'hero_heading',
        'hero_description',
        'hero_button_text',
        'is_active',
    ];
  
    public function domains() 
    { 
        return $this->hasMany(Domain::class); 
    }

    public function users() 
    { 
        return $this->hasMany(User::class); 
    }

    public function categories() { 
        return $this->hasMany(Category::class); 
    }

    public function products() 
    { 
        return $this->hasMany(Product::class); 
    }
    
    public function orders() 
    { 
        return $this->hasMany(Order::class); 
    }
}
