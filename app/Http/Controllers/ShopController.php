<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Http\Requests\Shop\UpdateShopBannerSettingsRequest;
use App\Http\Requests\Shop\StoreShopRequest;
use App\Http\Requests\Shop\UpdateShopRequest;
use App\Interfaces\ShopRepositoryInterface;
use App\Models\AppSetting;
use App\Models\Shop;
use App\Services\ShopService;
use App\Utils\AppSettingKeys;
use App\Utils\Constants;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function __construct(
        private readonly ShopRepositoryInterface $shopRepository,
        private readonly ShopService $shopService
    ) {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Shop::class);

        $shops = $this->shopRepository->forAdminList(Auth::user());

        return view('admin.shop.index', compact('shops'));
    }

    public function create(): View
    {
        $this->authorize('create', Shop::class);

        return view('admin.shop.create');
    }

    public function store(StoreShopRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->shopService->create($data);

        return redirect()->route('shop.index')->with('success', 'Shop created successfully.');
    }

    public function edit(Shop $shop): View
    {
        $this->authorize('update', $shop);

        return view('admin.shop.edit', compact('shop'));
    }

    public function editSettingsForShop(Shop $shop): View
    {
        $this->ensureShopSettingsAccess($shop);

        $currentShop = $shop;
        $isContextShop = true;
        $formAction = route('admin.shop.settings.update', AdminShopRouteId::encode($shop, Auth::user()));
        $pickupLeadDays = $shop->pickupLeadDays();
        $accentColor = $shop->accentColor();
        $buttonFontColor = $shop->buttonFontColor();
        $orderButtonText = $shop->orderButtonText();
        $isAddToCartEnabled = $shop->isAddToCartEnabled();
        $defaultAccentColor = AppSettingKeys::DEFAULT_ACCENT_COLOR;
        $defaultButtonFontColor = AppSettingKeys::DEFAULT_BUTTON_FONT_COLOR;
        $shopAccessType = $shop->shopAccessType();
        $storedShopAccessPass = $shop->accessPass();
        $hasShopAccessPass = $storedShopAccessPass !== null;
        $shopAccessPassValue = $hasShopAccessPass && preg_match('/^\d{4}$/', $storedShopAccessPass)
            ? $storedShopAccessPass
            : '';
        $shopAccessPassNeedsReset = $hasShopAccessPass && $shopAccessPassValue === '';
        $paymentModes = $shop->paymentModes();
        $stripePublishableKey = $shop->stripePublishableKey();
        $stripeSecretKey = $shop->stripeSecretKey();
        $hasStripeSecretKey = $stripeSecretKey !== null;
        $stripeSecretKeyMasked = $this->maskSecretValue($stripeSecretKey);
        $stripeBackgroundColor = $shop->stripeBackgroundColor();
        $stripeButtonColor = $shop->stripeButtonColor();
        $stripeDisplayName = $shop->stripeDisplayName();
        $stripeIconUrl = $shop->stripeIconUrl();
        $stripeLogoUrl = $shop->stripeLogoUrl();
        $stripePreferLogoOverIcon = $shop->stripePreferLogoOverIcon();
        $stripeCheckoutExpiresMinutes = $shop->stripeCheckoutExpiresMinutes();
        $stripeWebhookSecret = $shop->stripeWebhookSecret();
        $hasStripeWebhookSecret = $stripeWebhookSecret !== null;
        $stripeWebhookSecretMasked = $this->maskSecretValue($stripeWebhookSecret);
        $defaultStripeBackgroundColor = AppSettingKeys::DEFAULT_STRIPE_BACKGROUND_COLOR;
        $seoMetaTitle = $shop->seoMetaTitle();
        $seoMetaDescription = $shop->seoMetaDescription();
        $seoMetaKeywords = $shop->seoMetaKeywords();
        $seoFaviconUrl = $shop->seoFaviconUrl();
        $seoOgImageUrl = $shop->seoOgImageUrl();
        $productPlaceholderImageUrl = $shop->productPlaceholderImageUrl();

        return view('admin.shop.settings', compact('shop', 'currentShop', 'isContextShop', 'formAction', 'pickupLeadDays', 'accentColor', 'buttonFontColor', 'orderButtonText', 'isAddToCartEnabled', 'defaultAccentColor', 'defaultButtonFontColor', 'shopAccessType', 'shopAccessPassValue', 'hasShopAccessPass', 'shopAccessPassNeedsReset', 'paymentModes', 'stripePublishableKey', 'hasStripeSecretKey', 'stripeSecretKeyMasked', 'stripeBackgroundColor', 'stripeButtonColor', 'stripeDisplayName', 'stripeIconUrl', 'stripeLogoUrl', 'stripePreferLogoOverIcon', 'stripeCheckoutExpiresMinutes', 'hasStripeWebhookSecret', 'stripeWebhookSecretMasked', 'defaultStripeBackgroundColor', 'seoMetaTitle', 'seoMetaDescription', 'seoMetaKeywords', 'seoFaviconUrl', 'seoOgImageUrl', 'productPlaceholderImageUrl'));
    }

    public function update(UpdateShopRequest $request, Shop $shop): RedirectResponse
    {
        $data = $request->validated();

        $this->shopService->update($shop, $data, Auth::user());
        
        return redirect()->route('shop.index')->with('success', 'Shop updated successfully.');
    }

    public function updateSettingsForShop(UpdateShopBannerSettingsRequest $request, Shop $shop): RedirectResponse
    {
        $this->ensureShopSettingsAccess($shop);

        $data = $request->validated();
        $pickupLeadDays = (int) ($data['pickup_lead_days'] ?? AppSettingKeys::DEFAULT_PICKUP_LEAD_DAYS);
        $accentColor = strtoupper((string) ($data['accent_color'] ?? AppSettingKeys::DEFAULT_ACCENT_COLOR));
        $buttonFontColor = strtoupper((string) ($data['button_font_color'] ?? AppSettingKeys::DEFAULT_BUTTON_FONT_COLOR));
        $orderButtonText = trim((string) ($data['order_button_text'] ?? ''));
        $isAddToCartEnabled = filter_var($data['shop_add_to_cart_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $shopAccessType = strtolower((string) ($data['shop_access_type'] ?? AppSettingKeys::DEFAULT_SHOP_ACCESS_TYPE));
        $shopAccessPass = trim((string) ($data['shop_access_pass'] ?? ''));
        $rawPaymentModes = $data['payment_modes'] ?? [];
        $paymentModes = array_values(array_unique(array_filter(array_map(
            static fn ($value) => strtolower(trim((string) $value)),
            is_array($rawPaymentModes) ? $rawPaymentModes : []
        ), static fn ($value) => in_array($value, [
            AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL,
            AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE,
        ], true))));

        if (count($paymentModes) === 0) {
            $paymentModes = [AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL];
        }

        $paymentMode = in_array(AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE, $paymentModes, true)
            ? (in_array(AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL, $paymentModes, true)
                ? AppSettingKeys::SHOP_PAYMENT_MODE_BOTH
                : AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE)
            : AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL;
        $stripePublishableKey = trim((string) ($data['stripe_publishable_key'] ?? ''));
        $stripeSecretKey = trim((string) ($data['stripe_secret_key'] ?? ''));
        $stripeBackgroundColor = strtoupper((string) ($data['stripe_background_color'] ?? AppSettingKeys::DEFAULT_STRIPE_BACKGROUND_COLOR));
        $stripeButtonColor = strtoupper((string) ($data['stripe_button_color'] ?? $accentColor));
        $stripeDisplayName = trim((string) ($data['stripe_display_name'] ?? ''));
        $stripePreferLogoOverIcon = filter_var($data['stripe_prefer_logo_over_icon'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $stripeCheckoutExpiresMinutes = (int) ($data['stripe_checkout_expires_minutes'] ?? $shop->stripeCheckoutExpiresMinutes());
        $stripeWebhookSecret = trim((string) ($data['stripe_webhook_secret'] ?? ''));
        $seoMetaTitle = trim((string) ($data['seo_meta_title'] ?? ''));
        $seoMetaDescription = trim((string) ($data['seo_meta_description'] ?? ''));
        $seoMetaKeywords = trim((string) ($data['seo_meta_keywords'] ?? ''));
        $stripeIconPath = isset($data['stripe_icon']) && $data['stripe_icon'] instanceof UploadedFile
            ? $this->storeStripeBrandingImage($shop, $data['stripe_icon'], AppSettingKeys::SHOP_STRIPE_ICON_PATH)
            : $shop->stripeIconPath();
        $stripeLogoPath = isset($data['stripe_logo']) && $data['stripe_logo'] instanceof UploadedFile
            ? $this->storeStripeBrandingImage($shop, $data['stripe_logo'], AppSettingKeys::SHOP_STRIPE_LOGO_PATH)
            : $shop->stripeLogoPath();
        $seoFaviconPath = isset($data['seo_favicon']) && $data['seo_favicon'] instanceof UploadedFile
            ? $this->storeSeoImage($shop, $data['seo_favicon'], AppSettingKeys::SHOP_SEO_FAVICON_PATH)
            : $shop->seoFaviconPath();
        $seoOgImagePath = isset($data['seo_og_image']) && $data['seo_og_image'] instanceof UploadedFile
            ? $this->storeSeoImage($shop, $data['seo_og_image'], AppSettingKeys::SHOP_SEO_OG_IMAGE_PATH)
            : $shop->seoOgImagePath();
        $productPlaceholderImagePath = isset($data['product_placeholder_image']) && $data['product_placeholder_image'] instanceof UploadedFile
            ? $this->storeSeoImage($shop, $data['product_placeholder_image'], AppSettingKeys::SHOP_PRODUCT_PLACEHOLDER_IMAGE_PATH)
            : $shop->productPlaceholderImagePath();

        if (! preg_match('/^#[0-9A-F]{6}$/', $stripeBackgroundColor)) {
            $stripeBackgroundColor = AppSettingKeys::DEFAULT_STRIPE_BACKGROUND_COLOR;
        }

        if (! preg_match('/^#[0-9A-F]{6}$/', $stripeButtonColor)) {
            $stripeButtonColor = $accentColor;
        }

        if (! preg_match('/^#[0-9A-F]{6}$/', $buttonFontColor)) {
            $buttonFontColor = AppSettingKeys::DEFAULT_BUTTON_FONT_COLOR;
        }

        $stripeCheckoutExpiresMinutes = max(30, min(1440, $stripeCheckoutExpiresMinutes));

        unset(
            $data['pickup_lead_days'],
            $data['accent_color'],
            $data['button_font_color'],
            $data['order_button_text'],
            $data['shop_add_to_cart_enabled'],
            $data['shop_access_type'],
            $data['shop_access_pass'],
            $data['payment_mode'],
            $data['payment_modes'],
            $data['stripe_publishable_key'],
            $data['stripe_secret_key'],
            $data['stripe_background_color'],
            $data['stripe_button_color'],
            $data['stripe_display_name'],
            $data['stripe_checkout_expires_minutes'],
            $data['stripe_webhook_secret'],
            $data['stripe_icon'],
            $data['stripe_logo'],
            $data['stripe_prefer_logo_over_icon'],
            $data['seo_meta_title'],
            $data['seo_meta_description'],
            $data['seo_meta_keywords'],
            $data['seo_favicon'],
            $data['seo_og_image'],
            $data['product_placeholder_image']
        );

        if ($shopAccessType === AppSettingKeys::SHOP_ACCESS_RESTRICTED && $shopAccessPass === '' && ! $shop->accessPass()) {
            return redirect()
                ->back()
                ->withErrors(['shop_access_pass' => 'Pass is required when shop access is Restricted.'])
                ->withInput();
        }

        if (in_array(AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE, $paymentModes, true)) {
            $effectivePublishableKey = $stripePublishableKey !== '' ? $stripePublishableKey : ($shop->stripePublishableKey() ?? '');
            $effectiveSecretKey = $stripeSecretKey !== '' ? $stripeSecretKey : ($shop->stripeSecretKey() ?? '');
            $effectiveWebhookSecret = $stripeWebhookSecret !== '' ? $stripeWebhookSecret : ($shop->stripeWebhookSecret() ?? '');
            if ($effectivePublishableKey === '') {
                return redirect()
                    ->back()
                    ->withErrors(['stripe_publishable_key' => 'Stripe Publishable Key is required when Stripe payment is enabled.'])
                    ->withInput();
            }
            if ($effectiveSecretKey === '') {
                return redirect()
                    ->back()
                    ->withErrors(['stripe_secret_key' => 'Stripe Secret Key is required when Stripe payment is enabled.'])
                    ->withInput();
            }
            if ($effectiveWebhookSecret === '') {
                return redirect()
                    ->back()
                    ->withErrors(['stripe_webhook_secret' => 'Stripe Webhook Secret is required when Stripe payment is enabled.'])
                    ->withInput();
            }
        }

        $this->shopService->update($shop, $data, Auth::user());

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::PICKUP_LEAD_DAYS,
            ],
            [
                'value' => (string) $pickupLeadDays,
            ]
        );

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::ACCENT_COLOR,
            ],
            [
                'value' => $accentColor,
            ]
        );

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::BUTTON_FONT_COLOR,
            ],
            [
                'value' => $buttonFontColor,
            ]
        );

        if ($orderButtonText !== '') {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::ORDER_BUTTON_TEXT,
                ],
                [
                    'value' => $orderButtonText,
                ]
            );
        } else {
            AppSetting::query()
                ->where('shop_id', $shop->id)
                ->where('key', AppSettingKeys::ORDER_BUTTON_TEXT)
                ->delete();
        }

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::SHOP_ADD_TO_CART_ENABLED,
            ],
            [
                'value' => $isAddToCartEnabled ? '1' : '0',
            ]
        );

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::SHOP_ACCESS_TYPE,
            ],
            [
                'value' => $shopAccessType,
            ]
        );

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::SHOP_PAYMENT_MODE,
            ],
            [
                'value' => $paymentMode,
            ]
        );

        if ($stripePublishableKey !== '') {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_STRIPE_PUBLISHABLE_KEY,
                ],
                [
                    'value' => $stripePublishableKey,
                ]
            );
        }

        if ($stripeSecretKey !== '') {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_STRIPE_SECRET_KEY,
                ],
                [
                    'value' => $stripeSecretKey,
                ]
            );
        }

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::SHOP_STRIPE_BACKGROUND_COLOR,
            ],
            [
                'value' => $stripeBackgroundColor,
            ]
        );

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::SHOP_STRIPE_BUTTON_COLOR,
            ],
            [
                'value' => $stripeButtonColor,
            ]
        );

        if ($stripeDisplayName !== '') {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_STRIPE_DISPLAY_NAME,
                ],
                [
                    'value' => $stripeDisplayName,
                ]
            );
        } else {
            AppSetting::query()
                ->where('shop_id', $shop->id)
                ->where('key', AppSettingKeys::SHOP_STRIPE_DISPLAY_NAME)
                ->delete();
        }

        if ($stripeIconPath) {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_STRIPE_ICON_PATH,
                ],
                [
                    'value' => $stripeIconPath,
                ]
            );
        }

        if ($stripeLogoPath) {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_STRIPE_LOGO_PATH,
                ],
                [
                    'value' => $stripeLogoPath,
                ]
            );
        }

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::SHOP_STRIPE_PREFER_LOGO_OVER_ICON,
            ],
            [
                'value' => $stripePreferLogoOverIcon ? '1' : '0',
            ]
        );

        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::SHOP_STRIPE_CHECKOUT_EXPIRES_MINUTES,
            ],
            [
                'value' => (string) $stripeCheckoutExpiresMinutes,
            ]
        );

        if ($stripeWebhookSecret !== '') {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_STRIPE_WEBHOOK_SECRET,
                ],
                [
                    'value' => $stripeWebhookSecret,
                ]
            );
        }

        if ($seoMetaTitle !== '') {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_SEO_META_TITLE,
                ],
                [
                    'value' => $seoMetaTitle,
                ]
            );
        } else {
            AppSetting::query()
                ->where('shop_id', $shop->id)
                ->where('key', AppSettingKeys::SHOP_SEO_META_TITLE)
                ->delete();
        }

        if ($seoMetaDescription !== '') {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_SEO_META_DESCRIPTION,
                ],
                [
                    'value' => $seoMetaDescription,
                ]
            );
        } else {
            AppSetting::query()
                ->where('shop_id', $shop->id)
                ->where('key', AppSettingKeys::SHOP_SEO_META_DESCRIPTION)
                ->delete();
        }

        if ($seoMetaKeywords !== '') {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_SEO_META_KEYWORDS,
                ],
                [
                    'value' => $seoMetaKeywords,
                ]
            );
        } else {
            AppSetting::query()
                ->where('shop_id', $shop->id)
                ->where('key', AppSettingKeys::SHOP_SEO_META_KEYWORDS)
                ->delete();
        }

        if ($seoFaviconPath) {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_SEO_FAVICON_PATH,
                ],
                [
                    'value' => $seoFaviconPath,
                ]
            );
        }

        if ($seoOgImagePath) {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_SEO_OG_IMAGE_PATH,
                ],
                [
                    'value' => $seoOgImagePath,
                ]
            );
        }

        if ($productPlaceholderImagePath) {
            AppSetting::query()->updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'key' => AppSettingKeys::SHOP_PRODUCT_PLACEHOLDER_IMAGE_PATH,
                ],
                [
                    'value' => $productPlaceholderImagePath,
                ]
            );
        }

        if ($shopAccessType === AppSettingKeys::SHOP_ACCESS_RESTRICTED) {
            if ($shopAccessPass !== '') {
                AppSetting::query()->updateOrCreate(
                    [
                        'shop_id' => $shop->id,
                        'key' => AppSettingKeys::SHOP_ACCESS_PASS_HASH,
                    ],
                    [
                        'value' => $shopAccessPass,
                    ]
                );
            }
        } else {
            AppSetting::query()
                ->where('shop_id', $shop->id)
                ->where('key', AppSettingKeys::SHOP_ACCESS_PASS_HASH)
                ->delete();
        }

        return redirect()
            ->route('admin.shop.settings.edit', AdminShopRouteId::encode($shop, Auth::user()))
            ->with('success', 'Shop settings updated successfully.');
    }

    public function destroy(Shop $shop): RedirectResponse
    {
        $this->authorize('delete', $shop);

        $this->shopService->delete($shop);

        return redirect()->route('shop.index')->with('success', 'Shop deleted successfully.');
    }

    public function toggleStatus(Shop $shop): JsonResponse
    {
        $this->authorize('update', $shop);

        $shop = $this->shopService->toggleStatus($shop, Auth::user());

        return response()->json([
            'message' => 'Shop status updated successfully.',
            'is_active' => (bool) $shop->is_active,
            'label' => $shop->is_active ? 'Active' : 'Inactive',
        ]);
    }

    public function revealStripeSecretForShop(Request $request, Shop $shop): JsonResponse
    {
        return $this->revealStripeSensitiveValueForShop(
            $request,
            $shop,
            fn (Shop $targetShop): ?string => $targetShop->stripeSecretKey(),
            'Stripe secret key is not configured for this shop.'
        );
    }

    public function revealStripeWebhookSecretForShop(Request $request, Shop $shop): JsonResponse
    {
        return $this->revealStripeSensitiveValueForShop(
            $request,
            $shop,
            fn (Shop $targetShop): ?string => $targetShop->stripeWebhookSecret(),
            'Stripe webhook secret is not configured for this shop.'
        );
    }

    private function storeStripeBrandingImage(Shop $shop, UploadedFile $file, string $settingKey): string
    {
        $currentPath = AppSetting::query()
            ->where('shop_id', $shop->id)
            ->where('key', $settingKey)
            ->value('value');

        if (is_string($currentPath) && $currentPath !== '' && Storage::disk('public')->exists($currentPath)) {
            Storage::disk('public')->delete($currentPath);
        }

        return $file->store('shops/stripe-branding', 'public');
    }

    private function storeSeoImage(Shop $shop, UploadedFile $file, string $settingKey): string
    {
        $currentPath = AppSetting::query()
            ->where('shop_id', $shop->id)
            ->where('key', $settingKey)
            ->value('value');

        if (is_string($currentPath) && $currentPath !== '' && Storage::disk('public')->exists($currentPath)) {
            Storage::disk('public')->delete($currentPath);
        }

        return $file->store('shops/seo', 'public');
    }

    private function ensureShopSettingsAccess(Shop $shop): void
    {
        $user = Auth::user();

        abort_unless($user, 403, 'Unauthorized.');

        if ($user->role === Constants::USER_TYPE_SUPER_ADMIN) {
            return;
        }

        abort_unless(
            $user->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $user->shop_id === (int) $shop->id,
            403,
            'You are not authorized to access this shop settings page.'
        );
    }

    private function maskSecretValue(?string $secret): ?string
    {
        $value = trim((string) $secret);
        if ($value === '') {
            return null;
        }

        $visibleSuffixLength = min(4, strlen($value));
        $suffix = substr($value, -$visibleSuffixLength);
        $maskedLength = max(strlen($value) - $visibleSuffixLength, 0);

        return str_repeat('*', $maskedLength) . $suffix;
    }

    private function revealStripeSensitiveValueForShop(
        Request $request,
        Shop $shop,
        \Closure $resolver,
        string $notConfiguredMessage
    ): JsonResponse {
        $this->ensureShopSettingsAccess($shop);

        $validator = Validator::make($request->all(), [
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Please enter your password to reveal the Stripe key.',
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $currentUser = Auth::user();
        if (! $currentUser || ! Hash::check((string) $validator->validated()['password'], (string) $currentUser->password)) {
            return response()->json([
                'message' => 'Password verification failed.',
            ], 422);
        }

        $secretValue = trim((string) $resolver($shop));
        if ($secretValue === '') {
            return response()->json([
                'message' => $notConfiguredMessage,
            ], 404);
        }

        return response()->json([
            'secret_key' => $secretValue,
        ]);
    }
}
