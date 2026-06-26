<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Utils\AppSettingKeys;
use App\Utils\Constants;

class Shop extends Model
{
    use LogsActivity;

    protected $table = "shops";
    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'address',
        'domain_url',
        'domain_host',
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

    public function abuseUserEmails()
    {
        return $this->hasMany(AbuseUserEmail::class);
    }

    public function appSettings()
    {
        return $this->hasMany(AppSetting::class);
    }

    public function mailTemplates()
    {
        return $this->hasMany(ShopMailTemplate::class);
    }

    public function appSettingValue(string $key, mixed $default = null): mixed
    {
        if ($this->relationLoaded('appSettings')) {
            return $this->appSettings->firstWhere('key', $key)?->value ?? $default;
        }

        return $this->appSettings()->where('key', $key)->value('value') ?? $default;
    }

    public function pickupLeadDays(): int
    {
        $value = (int) $this->appSettingValue(
            AppSettingKeys::PICKUP_LEAD_DAYS,
            AppSettingKeys::DEFAULT_PICKUP_LEAD_DAYS
        );

        return max($value, 0);
    }

    public function accentColor(): string
    {
        $value = strtoupper((string) $this->appSettingValue(
            AppSettingKeys::ACCENT_COLOR,
            AppSettingKeys::DEFAULT_ACCENT_COLOR
        ));

        if (!preg_match('/^#[0-9A-F]{6}$/', $value)) {
            return AppSettingKeys::DEFAULT_ACCENT_COLOR;
        }

        return $value;
    }

    public function buttonFontColor(): string
    {
        $value = strtoupper((string) $this->appSettingValue(
            AppSettingKeys::BUTTON_FONT_COLOR,
            AppSettingKeys::DEFAULT_BUTTON_FONT_COLOR
        ));

        if (!preg_match('/^#[0-9A-F]{6}$/', $value)) {
            return AppSettingKeys::DEFAULT_BUTTON_FONT_COLOR;
        }

        return $value;
    }

    public function orderButtonText(): string
    {
        return trim((string) $this->appSettingValue(
            AppSettingKeys::ORDER_BUTTON_TEXT,
            ''
        ));
    }

    public function shopAccessType(): string
    {
        $value = strtolower((string) $this->appSettingValue(
            AppSettingKeys::SHOP_ACCESS_TYPE,
            AppSettingKeys::DEFAULT_SHOP_ACCESS_TYPE
        ));

        return in_array($value, [AppSettingKeys::SHOP_ACCESS_PUBLIC, AppSettingKeys::SHOP_ACCESS_RESTRICTED], true)
            ? $value
            : AppSettingKeys::DEFAULT_SHOP_ACCESS_TYPE;
    }

    public function isRestrictedAccess(): bool
    {
        return $this->shopAccessType() === AppSettingKeys::SHOP_ACCESS_RESTRICTED;
    }

    public function accessPass(): ?string
    {
        $value = trim((string) $this->appSettingValue(AppSettingKeys::SHOP_ACCESS_PASS_HASH, ''));

        return $value !== '' ? $value : null;
    }

    public function accessPassHash(): ?string
    {
        return $this->accessPass();
    }

    public function paymentMode(): string
    {
        $value = strtolower((string) $this->appSettingValue(
            AppSettingKeys::SHOP_PAYMENT_MODE,
            AppSettingKeys::DEFAULT_SHOP_PAYMENT_MODE
        ));

        return in_array($value, [
            AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL,
            AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE,
            AppSettingKeys::SHOP_PAYMENT_MODE_BOTH,
        ], true)
            ? $value
            : AppSettingKeys::DEFAULT_SHOP_PAYMENT_MODE;
    }

    public function paymentModes(): array
    {
        return match ($this->paymentMode()) {
            AppSettingKeys::SHOP_PAYMENT_MODE_BOTH => [
                AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL,
                AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE,
            ],
            AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE => [AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE],
            default => [AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL],
        };
    }

    public function isStripePaymentEnabled(): bool
    {
        return in_array(AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE, $this->paymentModes(), true);
    }

    public function isAddToCartEnabled(): bool
    {
        $value = strtolower(trim((string) $this->appSettingValue(
            AppSettingKeys::SHOP_ADD_TO_CART_ENABLED,
            AppSettingKeys::DEFAULT_SHOP_ADD_TO_CART_ENABLED ? '1' : '0'
        )));

        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }

    public function stripePublishableKey(): ?string
    {
        $value = trim((string) $this->appSettingValue(AppSettingKeys::SHOP_STRIPE_PUBLISHABLE_KEY, ''));

        return $value !== '' ? $value : null;
    }

    public function stripeSecretKey(): ?string
    {
        $value = trim((string) $this->appSettingValue(AppSettingKeys::SHOP_STRIPE_SECRET_KEY, ''));

        return $value !== '' ? $value : null;
    }

    public function stripeBackgroundColor(): string
    {
        $value = strtoupper((string) $this->appSettingValue(
            AppSettingKeys::SHOP_STRIPE_BACKGROUND_COLOR,
            AppSettingKeys::DEFAULT_STRIPE_BACKGROUND_COLOR
        ));

        if (!preg_match('/^#[0-9A-F]{6}$/', $value)) {
            return AppSettingKeys::DEFAULT_STRIPE_BACKGROUND_COLOR;
        }

        return $value;
    }

    public function stripeButtonColor(): string
    {
        $value = strtoupper((string) $this->appSettingValue(
            AppSettingKeys::SHOP_STRIPE_BUTTON_COLOR,
            $this->accentColor()
        ));

        if (!preg_match('/^#[0-9A-F]{6}$/', $value)) {
            return $this->accentColor();
        }

        return $value;
    }

    public function stripeDisplayName(): string
    {
        $value = trim((string) $this->appSettingValue(
            AppSettingKeys::SHOP_STRIPE_DISPLAY_NAME,
            $this->name
        ));

        return $value !== '' ? $value : (string) $this->name;
    }

    public function stripeIconPath(): ?string
    {
        $value = trim((string) $this->appSettingValue(AppSettingKeys::SHOP_STRIPE_ICON_PATH, ''));

        return $value !== '' ? ltrim($value, '/') : null;
    }

    public function stripeLogoPath(): ?string
    {
        $value = trim((string) $this->appSettingValue(AppSettingKeys::SHOP_STRIPE_LOGO_PATH, ''));

        return $value !== '' ? ltrim($value, '/') : null;
    }

    public function stripeIconUrl(): ?string
    {
        $path = $this->stripeIconPath();

        return $path ? asset('storage/' . $path) : null;
    }

    public function stripeLogoUrl(): ?string
    {
        $path = $this->stripeLogoPath();

        return $path ? asset('storage/' . $path) : null;
    }

    public function stripePreferLogoOverIcon(): bool
    {
        $value = strtolower(trim((string) $this->appSettingValue(
            AppSettingKeys::SHOP_STRIPE_PREFER_LOGO_OVER_ICON,
            AppSettingKeys::DEFAULT_SHOP_STRIPE_PREFER_LOGO_OVER_ICON ? '1' : '0'
        )));

        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }

    public function stripeCheckoutExpiresMinutes(): int
    {
        $value = (int) $this->appSettingValue(
            AppSettingKeys::SHOP_STRIPE_CHECKOUT_EXPIRES_MINUTES,
            config('services.stripe.checkout_expires_minutes', AppSettingKeys::DEFAULT_STRIPE_CHECKOUT_EXPIRES_MINUTES)
        );

        return max(30, min(1440, $value));
    }

    public function stripeWebhookSecret(): ?string
    {
        $value = trim((string) $this->appSettingValue(
            AppSettingKeys::SHOP_STRIPE_WEBHOOK_SECRET,
            config('services.stripe.webhook_secret', '')
        ));

        return $value !== '' ? $value : null;
    }

    public function seoMetaTitle(): string
    {
        $value = trim((string) $this->appSettingValue(
            AppSettingKeys::SHOP_SEO_META_TITLE,
            $this->name
        ));

        return $value !== '' ? $value : (string) $this->name;
    }

    public function seoMetaDescription(): string
    {
        $value = trim((string) $this->appSettingValue(
            AppSettingKeys::SHOP_SEO_META_DESCRIPTION,
            $this->seo_meta_description
        ));

        return $value !== '' ? $value : trim((string) $this->seo_meta_description);
    }

    public function seoMetaKeywords(): string
    {
        return trim((string) $this->appSettingValue(AppSettingKeys::SHOP_SEO_META_KEYWORDS, ''));
    }

    public function seoFaviconPath(): ?string
    {
        $value = trim((string) $this->appSettingValue(AppSettingKeys::SHOP_SEO_FAVICON_PATH, ''));

        return $value !== '' ? ltrim($value, '/') : null;
    }

    public function seoFaviconUrl(): ?string
    {
        $path = $this->seoFaviconPath();

        return $path ? asset('storage/' . $path) : null;
    }

    public function seoOgImagePath(): ?string
    {
        $value = trim((string) $this->appSettingValue(AppSettingKeys::SHOP_SEO_OG_IMAGE_PATH, ''));

        return $value !== '' ? ltrim($value, '/') : null;
    }

    public function seoOgImageUrl(): ?string
    {
        $path = $this->seoOgImagePath();

        return $path ? asset('storage/' . $path) : null;
    }

    public function productPlaceholderImagePath(): ?string
    {
        $value = trim((string) $this->appSettingValue(AppSettingKeys::SHOP_PRODUCT_PLACEHOLDER_IMAGE_PATH, ''));

        return $value !== '' ? ltrim($value, '/') : null;
    }

    public function productPlaceholderImageUrl(): ?string
    {
        $path = $this->productPlaceholderImagePath();

        return $path ? asset('storage/' . $path) : null;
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
