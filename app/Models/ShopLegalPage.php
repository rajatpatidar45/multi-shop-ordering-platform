<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopLegalPage extends Model
{
    protected $table = "shop_legal_pages";
    protected $fillable = [
        'shop_id',
        'type',
        'title',
        'content',
        'is_active',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

}
