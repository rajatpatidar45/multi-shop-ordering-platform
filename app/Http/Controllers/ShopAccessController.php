<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Shop;
use App\Utils\AppSettingKeys;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ShopAccessController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        /** @var Shop|null $shop */
        $shop = $request->attributes->get('shop');
        abort_unless($shop instanceof Shop, 404, 'Shop not found.');

        if ($this->hasAccess($request, $shop)) {
            return $this->redirectToIntended($request, $shop);
        }

        return view('shop.access', [
            'shop' => $shop,
            'routeShop' => $this->resolveRouteShopValue($request, $shop),
            'verifyRouteName' => $this->shopAccessVerifyRouteName($request),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        /** @var Shop|null $shop */
        $shop = $request->attributes->get('shop');
        abort_unless($shop instanceof Shop, 404, 'Shop not found.');

        if (! $shop->isRestrictedAccess()) {
            return redirect()->route($this->shopRootRouteName($request), [
                'shopSubdomain' => $this->resolveRouteShopValue($request, $shop),
            ]);
        }

        $validated = $request->validate([
            'shop_pass' => 'required',
        ]);

        $savedPass = $shop->accessPass();
        $enteredPass = (string) $validated['shop_pass'];
        $isValid = false;

        if ($savedPass && $enteredPass === $savedPass) {
            $isValid = true;
        } elseif ($savedPass && $this->looksLikeBcryptHash($savedPass)) {
            if (Hash::check($enteredPass, $savedPass)) {
                // Backward compatibility: migrate old hashed value to plain 4-digit pass.
                AppSetting::query()->updateOrCreate(
                    [
                        'shop_id' => $shop->id,
                        'key' => AppSettingKeys::SHOP_ACCESS_PASS_HASH,
                    ],
                    [
                        'value' => $enteredPass,
                    ]
                );
                $isValid = true;
            }
        }

        if (! $isValid) {
            return redirect()
                ->back()
                ->withErrors(['shop_pass' => 'Invalid passcode.'])
                ->withInput();
        }

        if ($request->hasSession()) {
            $request->session()->put($this->sessionKey((int) $shop->id), true);
        }

        return $this->redirectToIntended($request, $shop);
    }

    private function hasAccess(Request $request, Shop $shop): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        return (bool) $request->session()->get($this->sessionKey((int) $shop->id), false);
    }

    private function redirectToIntended(Request $request, Shop $shop): RedirectResponse
    {
        if ($request->hasSession()) {
            $intended = (string) $request->session()->pull('shop_access_intended_url', '');
            if ($intended !== '' && ! $this->isAssetLikeUrl($intended)) {
                return redirect()->to($intended);
            }
        }

        return redirect()->route($this->shopRootRouteName($request), [
            'shopSubdomain' => $this->resolveRouteShopValue($request, $shop),
        ]);
    }

    private function resolveRouteShopValue(Request $request, Shop $shop): string
    {
        $routeShop = strtolower(trim((string) $request->route('shopSubdomain')));
        if ($routeShop !== '') {
            return $routeShop;
        }

        $host = strtolower(trim((string) $request->getHost()));
        $baseDomain = strtolower(trim((string) config('domains.base')));
        $shopFromHost = $this->extractShopFromHost($host, $baseDomain);

        if ($shopFromHost !== null) {
            return $shopFromHost;
        }

        $shopFromDomainHost = $this->extractShopFromHost((string) ($shop->domain_host ?? ''), $baseDomain);
        if ($shopFromDomainHost !== null) {
            return $shopFromDomainHost;
        }

        return strtolower((string) $shop->id);
    }

    private function extractShopFromHost(string $host, string $baseDomain): ?string
    {
        $host = strtolower(trim($host));
        if ($host === '') {
            return null;
        }

        $normalizedBase = ltrim($baseDomain, '.');
        if ($normalizedBase !== '' && str_ends_with($host, '.' . $normalizedBase)) {
            $subdomain = (string) substr($host, 0, -strlen('.' . $normalizedBase));
            return $subdomain !== '' && ! str_contains($subdomain, '.') ? $subdomain : null;
        }

        return ! str_contains($host, '.') ? $host : null;
    }

    private function sessionKey(int $shopId): string
    {
        return 'shop_access_granted_' . $shopId;
    }

    private function looksLikeBcryptHash(string $value): bool
    {
        return preg_match('/^\$2[ayb]\$/', $value) === 1;
    }

    private function isAssetLikeUrl(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $trimmedPath = trim($path, '/');

        if ($trimmedPath === '' || $trimmedPath === 'shop-access') {
            return true;
        }

        return preg_match('/\.[a-z0-9]{2,8}$/i', $trimmedPath) === 1;
    }

    private function shopRootRouteName(Request $request): string
    {
        if ($this->isWwwSubdomainStorefrontRequest($request)) {
            return 'shop.www.root';
        }

        if ($this->isWwwBasePathStorefrontRequest($request)) {
            return 'shop.path.www.root';
        }

        return $this->isPathBasedStorefrontRequest($request)
            ? 'shop.path.root'
            : 'shop.root';
    }

    private function shopAccessVerifyRouteName(Request $request): string
    {
        if ($this->isWwwSubdomainStorefrontRequest($request)) {
            return 'shop.www.access.verify';
        }

        if ($this->isWwwBasePathStorefrontRequest($request)) {
            return 'shop.path.www.access.verify';
        }

        return $this->isPathBasedStorefrontRequest($request)
            ? 'shop.path.access.verify'
            : 'shop.access.verify';
    }

    private function isPathBasedStorefrontRequest(Request $request): bool
    {
        $name = (string) ($request->route()?->getName() ?? '');

        return str_starts_with($name, 'shop.path.');
    }

    private function isWwwSubdomainStorefrontRequest(Request $request): bool
    {
        $name = (string) ($request->route()?->getName() ?? '');

        return str_starts_with($name, 'shop.www.');
    }

    private function isWwwBasePathStorefrontRequest(Request $request): bool
    {
        $name = (string) ($request->route()?->getName() ?? '');

        return str_starts_with($name, 'shop.path.www.');
    }
}
