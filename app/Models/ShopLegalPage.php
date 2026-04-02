<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopLegalPage extends Model
{
    public const TYPE_PRIVACY = 'privacy_policy';
    public const TYPE_TERMS = 'terms_and_conditions';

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

    public static function types(): array
    {
        return [
            self::TYPE_PRIVACY,
            self::TYPE_TERMS,
        ];
    }
}
