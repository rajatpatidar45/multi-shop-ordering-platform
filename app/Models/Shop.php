<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Utils\Constants;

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

    public function shopAdmin()
    {
        return $this->hasOne(User::class)->where('role', Constants::USER_TYPE_SHOP_ADMIN);
    }

    public function categories() { 
        return $this->hasMany(Category::class); 
    }

    public function legalPages()
    {
        return $this->hasMany(ShopLegalPage::class);
    }

    public function products() 
    { 
        return $this->hasMany(Product::class); 
    }
    
    public function orders() 
    { 
        return $this->hasMany(Order::class); 
    }

    protected function heroBannerUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->hero_banner
                ? asset('storage/' . ltrim($this->hero_banner, '/'))
                : null
        );
    }

    protected function assignedShopAdminEmail(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->shopAdmin?->email
        );
    }
}
