<?php

namespace App\Utils;

class AppSettingKeys
{
    public const PICKUP_LEAD_DAYS = 'pickup_lead_days';
    public const ACCENT_COLOR = 'accent_color';
    public const SHOP_ACCESS_TYPE = 'shop_access_type';
    public const SHOP_ACCESS_PASS_HASH = 'shop_access_pass_hash';

    public const DEFAULT_PICKUP_LEAD_DAYS = 3;
    public const DEFAULT_ACCENT_COLOR = '#FFC61A';
    public const SHOP_ACCESS_PUBLIC = 'public';
    public const SHOP_ACCESS_RESTRICTED = 'restricted';
    public const DEFAULT_SHOP_ACCESS_TYPE = self::SHOP_ACCESS_PUBLIC;
}
