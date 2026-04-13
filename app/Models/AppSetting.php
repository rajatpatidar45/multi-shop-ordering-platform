<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Utils\AppSettingKeys;
use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    use LogsActivity;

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
        AppSettingKeys::SHOP_STRIPE_WEBHOOK_SECRET,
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

    protected function transformActivityLogProperties(array $properties, string $event): array
    {
        $key = (string) (
            data_get($properties, 'attributes.key')
            ?: data_get($properties, 'old.key')
            ?: $this->key
        );

        if (! in_array($key, self::SENSITIVE_KEYS, true)) {
            return $properties;
        }

        if (isset($properties['attributes']['value'])) {
            $properties['attributes']['value'] = '***';
        }

        if (isset($properties['old']['value'])) {
            $properties['old']['value'] = '***';
        }

        return $properties;
    }
}
