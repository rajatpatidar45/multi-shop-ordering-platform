<?php

namespace App\Models;

use App\Utils\AppSettingKeys;
use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $fillable = [
        'shop_id',
        'key',
        'value',
    ];

    private const SENSITIVE_KEYS = [
        AppSettingKeys::SHOP_ACCESS_PASS_HASH,
        AppSettingKeys::SHOP_STRIPE_PUBLISHABLE_KEY,
        AppSettingKeys::SHOP_STRIPE_SECRET_KEY,
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function toArray(): array
    {
        $data = parent::toArray();

        if (in_array((string) ($this->key ?? ''), self::SENSITIVE_KEYS, true)) {
            $data['value'] = null;
        }

        return $data;
    }
}
