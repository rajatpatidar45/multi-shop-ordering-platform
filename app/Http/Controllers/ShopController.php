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
use Illuminate\Support\Facades\Auth;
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
        $defaultAccentColor = AppSettingKeys::DEFAULT_ACCENT_COLOR;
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

        return view('admin.shop.settings', compact('shop', 'currentShop', 'isContextShop', 'formAction', 'pickupLeadDays', 'accentColor', 'defaultAccentColor', 'shopAccessType', 'shopAccessPassValue', 'hasShopAccessPass', 'shopAccessPassNeedsReset', 'paymentModes', 'stripePublishableKey', 'stripeSecretKey'));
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
        unset(
            $data['pickup_lead_days'],
            $data['accent_color'],
            $data['shop_access_type'],
            $data['shop_access_pass'],
            $data['payment_mode'],
            $data['payment_modes'],
            $data['stripe_publishable_key'],
            $data['stripe_secret_key']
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

    private function ensureShopSettingsAccess(Shop $shop): void
    {
        $user = Auth::user();

        if ($user->role === Constants::USER_TYPE_SUPER_ADMIN) {
            return;
        }

        abort_unless(
            $user->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $user->shop_id === (int) $shop->id,
            403,
            'You are not allowed to access this shop.'
        );
    }
}
