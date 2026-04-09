<?php

namespace App\Utils;

class AppSettingKeys
{
    public const PICKUP_LEAD_DAYS = 'pickup_lead_days';
    public const ACCENT_COLOR = 'accent_color';
    public const SHOP_ACCESS_TYPE = 'shop_access_type';
    public const SHOP_ACCESS_PASS_HASH = 'shop_access_pass_hash';
    public const SHOP_PAYMENT_MODE = 'shop_payment_mode';
    public const SHOP_STRIPE_PUBLISHABLE_KEY = 'shop_stripe_publishable_key';
    public const SHOP_STRIPE_SECRET_KEY = 'shop_stripe_secret_key';

    public const DEFAULT_PICKUP_LEAD_DAYS = 3;
    public const DEFAULT_ACCENT_COLOR = '#FFC61A';
    public const SHOP_ACCESS_PUBLIC = 'public';
    public const SHOP_ACCESS_RESTRICTED = 'restricted';
    public const DEFAULT_SHOP_ACCESS_TYPE = self::SHOP_ACCESS_PUBLIC;
    public const SHOP_PAYMENT_MODE_NORMAL = 'normal';
    public const SHOP_PAYMENT_MODE_STRIPE = 'stripe';
    public const SHOP_PAYMENT_MODE_BOTH = 'both';
    public const DEFAULT_SHOP_PAYMENT_MODE = self::SHOP_PAYMENT_MODE_NORMAL;
}
