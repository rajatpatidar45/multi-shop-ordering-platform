<?php

namespace App\Utils;

class AppSettingKeys
{
    public const PICKUP_LEAD_DAYS = 'pickup_lead_days';
    public const ACCENT_COLOR = 'accent_color';
    public const BUTTON_FONT_COLOR = 'button_font_color';
    public const ORDER_BUTTON_TEXT = 'order_button_text';
    public const SHOP_ACCESS_TYPE = 'shop_access_type';
    public const SHOP_ACCESS_PASS_HASH = 'shop_access_pass_hash';
    public const SHOP_PAYMENT_MODE = 'shop_payment_mode';
    public const SHOP_STRIPE_PUBLISHABLE_KEY = 'shop_stripe_publishable_key';
    public const SHOP_STRIPE_SECRET_KEY = 'shop_stripe_secret_key';
    public const SHOP_STRIPE_BACKGROUND_COLOR = 'shop_stripe_background_color';
    public const SHOP_STRIPE_BUTTON_COLOR = 'shop_stripe_button_color';
    public const SHOP_STRIPE_DISPLAY_NAME = 'shop_stripe_display_name';
    public const SHOP_STRIPE_ICON_PATH = 'shop_stripe_icon_path';
    public const SHOP_STRIPE_LOGO_PATH = 'shop_stripe_logo_path';
    public const SHOP_STRIPE_PREFER_LOGO_OVER_ICON = 'shop_stripe_prefer_logo_over_icon';
    public const SHOP_STRIPE_CHECKOUT_EXPIRES_MINUTES = 'shop_stripe_checkout_expires_minutes';
    public const SHOP_STRIPE_WEBHOOK_SECRET = 'shop_stripe_webhook_secret';
    public const SHOP_SEO_META_TITLE = 'shop_seo_meta_title';
    public const SHOP_SEO_META_DESCRIPTION = 'shop_seo_meta_description';
    public const SHOP_SEO_META_KEYWORDS = 'shop_seo_meta_keywords';
    public const SHOP_SEO_FAVICON_PATH = 'shop_seo_favicon_path';
    public const SHOP_SEO_OG_IMAGE_PATH = 'shop_seo_og_image_path';
    public const SHOP_PRODUCT_PLACEHOLDER_IMAGE_PATH = 'shop_product_placeholder_image_path';
    public const SHOP_ADD_TO_CART_ENABLED = 'shop_add_to_cart_enabled';
    public const EMAIL_VERIFICATION_DISPOSABLE_MESSAGE = 'email_verification_disposable_message';
    public const EMAIL_VERIFICATION_INVALID_FORMAT_MESSAGE = 'email_verification_invalid_format_message';
    public const EMAIL_VERIFICATION_RISKY_MESSAGE = 'email_verification_risky_message';

    public const DEFAULT_PICKUP_LEAD_DAYS = 3;
    public const DEFAULT_ACCENT_COLOR = '#FFC61A';
    public const DEFAULT_BUTTON_FONT_COLOR = '#000000';
    public const SHOP_ACCESS_PUBLIC = 'public';
    public const SHOP_ACCESS_RESTRICTED = 'restricted';
    public const DEFAULT_SHOP_ACCESS_TYPE = self::SHOP_ACCESS_PUBLIC;
    public const SHOP_PAYMENT_MODE_NORMAL = 'normal';
    public const SHOP_PAYMENT_MODE_STRIPE = 'stripe';
    public const SHOP_PAYMENT_MODE_BOTH = 'both';
    public const DEFAULT_SHOP_PAYMENT_MODE = self::SHOP_PAYMENT_MODE_NORMAL;
    public const DEFAULT_STRIPE_BACKGROUND_COLOR = '#FFFFFF';
    public const DEFAULT_SHOP_ADD_TO_CART_ENABLED = true;
    public const DEFAULT_SHOP_STRIPE_PREFER_LOGO_OVER_ICON = true;
    public const DEFAULT_STRIPE_CHECKOUT_EXPIRES_MINUTES = 30;
    public const DEFAULT_EMAIL_VERIFICATION_DISPOSABLE_MESSAGE = 'Temporary or disposable email addresses are not allowed.';
    public const DEFAULT_EMAIL_VERIFICATION_INVALID_FORMAT_MESSAGE = 'Please enter a valid email address.';
    public const DEFAULT_EMAIL_VERIFICATION_RISKY_MESSAGE = 'Please enter a valid non-risky email address.';
}
