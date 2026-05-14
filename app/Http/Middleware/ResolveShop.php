<?php

namespace App\Http\Middleware;

use App\ApiId;
use App\Models\Domain;
use App\Models\Shop;
use Closure;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ResolveShop
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestHost = strtolower(trim((string) $request->getHost()));
        $routeShop = strtolower(trim((string) $request->route('shopSubdomain')));
        $shop = $this->resolveShopByHost($requestHost, $routeShop);

        if (! $shop && $request->is('api/*')) {
            $shop = $this->resolveShopByRequestShopId($request);
        }

        if (! $shop && app()->environment('local')) {
            $localShopId = config('admin.local_shop_id');

            if ($localShopId) {
                $shop = Shop::query()->find($localShopId);
            }
        }

        if (! $shop) {
            abort(404, 'Shop not found.');
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        $isAccessRoute = str_ends_with($routeName, 'access.show')
            || str_ends_with($routeName, 'access.verify');

        if (! $request->is('api/*') && $shop->isRestrictedAccess() && ! $isAccessRoute) {
            $sessionKey = 'shop_access_granted_' . $shop->id;
            $isGranted = $request->hasSession() && (bool) $request->session()->get($sessionKey, false);

            if (! $isGranted) {
                if ($request->hasSession() && $this->shouldRememberIntendedUrl($request)) {
                    $request->session()->put('shop_access_intended_url', $request->fullUrl());
                }

                return redirect()->route($this->shopAccessShowRouteName($request), [
                    'shopSubdomain' => $this->resolveRouteShopValue($request, $shop),
                ]);
            }
        }

        $request->attributes->set('shop', $shop);

        return $next($request);
    }

    private function resolveShopByRequestShopId(Request $request): ?Shop
    {
        $rawShopId = trim((string) $request->query('shop_id', ''));
        if ($rawShopId === '') {
            return null;
        }

        try {
            $shopId = ApiId::decode($rawShopId, 'Invalid shop id.');
        } catch (RuntimeException) {
            return null;
        }

        if ($shopId <= 0) {
            return null;
        }

        return Shop::query()->find($shopId);
    }

    private function resolveShopByHost(string $requestHost, string $routeShop): ?Shop
    {
        if ($requestHost === '') {
            return null;
        }

        $baseDomain = strtolower(trim((string) config('domains.base')));
        $normalizedBaseDomain = ltrim($baseDomain, '.');
        $shopFromHost = $this->extractShopFromHost($requestHost, $normalizedBaseDomain);

        $candidateHosts = array_values(array_unique(array_filter([
            $requestHost,
            $routeShop !== '' ? $routeShop : null,
            $shopFromHost,
            $routeShop !== '' && $normalizedBaseDomain !== '' ? $routeShop . '.' . $normalizedBaseDomain : null,
            $shopFromHost !== null && $normalizedBaseDomain !== '' ? $shopFromHost . '.' . $normalizedBaseDomain : null,
        ])));

        foreach ($candidateHosts as $candidateHost) {
            $shop = Shop::query()
                ->whereRaw('LOWER(domain_host) = ?', [$candidateHost])
                ->first();

            if ($shop) {
                return $shop;
            }

            // Backward-compatible fallback for environments still using the legacy domains table.
            $legacyShop = Domain::query()
                ->with('shop')
                ->whereRaw('LOWER(domain) = ?', [$candidateHost])
                ->first()?->shop;

            if ($legacyShop) {
                return $legacyShop;
            }
        }

        // Backward-compatible fallback for environments where domain_host is not yet populated,
        // but domain_url still contains the storefront host.
        $shopByDomainUrl = $this->resolveShopByDomainUrl($candidateHosts);
        if ($shopByDomainUrl) {
            return $shopByDomainUrl;
        }

        $shopByConfiguredSubdomain = $this->resolveShopByConfiguredSubdomain($shopFromHost ?: $routeShop);
        if ($shopByConfiguredSubdomain) {
            return $shopByConfiguredSubdomain;
        }

        return null;
    }

    private function resolveRouteShopValue(Request $request, Shop $shop): string
    {
        $routeShop = trim((string) $request->route('shopSubdomain'));
        if ($routeShop !== '') {
            return strtolower($routeShop);
        }

        $host = strtolower(trim((string) $request->getHost()));
        $baseDomain = strtolower(trim((string) config('domains.base')));
        $shopFromHost = $this->extractShopFromHost($host, ltrim($baseDomain, '.'));
        if ($shopFromHost !== null) {
            return $shopFromHost;
        }

        $shopFromDomainHost = $this->extractShopFromHost((string) ($shop->domain_host ?? ''), ltrim($baseDomain, '.'));
        if ($shopFromDomainHost !== null) {
            return $shopFromDomainHost;
        }

        return strtolower((string) $shop->id);
    }

    private function shopAccessShowRouteName(Request $request): string
    {
        if ($this->isWwwSubdomainStorefrontRequest($request)) {
            return 'shop.www.access.show';
        }

        if ($this->isWwwBasePathStorefrontRequest($request)) {
            return 'shop.path.www.access.show';
        }

        return $this->isPathBasedStorefrontRequest($request)
            ? 'shop.path.access.show'
            : 'shop.access.show';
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

    private function shouldRememberIntendedUrl(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        $path = trim($request->path(), '/');
        if ($path !== '' && preg_match('/\.[a-z0-9]{2,8}$/i', $path) === 1) {
            return false;
        }

        $fetchDest = strtolower((string) $request->header('Sec-Fetch-Dest', ''));
        if ($fetchDest !== '' && ! in_array($fetchDest, ['document', 'empty'], true)) {
            return false;
        }

        return true;
    }

    private function extractShopFromHost(string $host, string $baseDomain): ?string
    {
        $host = strtolower(trim($host));
        if ($host === '') {
            return null;
        }

        if ($baseDomain !== '' && str_ends_with($host, '.' . $baseDomain)) {
            $subdomain = (string) substr($host, 0, -strlen('.' . $baseDomain));
            return $subdomain !== '' && ! str_contains($subdomain, '.') ? $subdomain : null;
        }

        return ! str_contains($host, '.') ? $host : null;
    }

    private function resolveShopByDomainUrl(array $candidateHosts): ?Shop
    {
        $candidateHosts = array_values(array_unique(array_filter(array_map(
            static fn ($host) => strtolower(trim((string) $host)),
            $candidateHosts
        ))));

        if ($candidateHosts === []) {
            return null;
        }

        $candidateSet = array_fill_keys($candidateHosts, true);

        $query = Shop::query()
            ->whereNotNull('domain_url')
            ->where('domain_url', '!=', '');

        $query->where(function ($builder) use ($candidateHosts) {
            foreach ($candidateHosts as $host) {
                $builder->orWhere('domain_url', 'like', '%' . $host . '%');
            }
        });

        /** @var \Illuminate\Support\Collection<int, Shop> $shops */
        $shops = $query->get();

        foreach ($shops as $shop) {
            $domainHost = $this->extractHostFromUrl((string) $shop->domain_url);
            if ($domainHost !== null && isset($candidateSet[$domainHost])) {
                return $shop;
            }
        }

        return null;
    }

    private function extractHostFromUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || trim($host) === '') {
            $host = parse_url('//' . ltrim($url, '/'), PHP_URL_HOST);
        }

        if (! is_string($host) || trim($host) === '') {
            return null;
        }

        return strtolower(trim($host));
    }

    private function resolveShopByConfiguredSubdomain(string $subdomain): ?Shop
    {
        $subdomain = strtolower(trim($subdomain));
        if ($subdomain === '' || str_contains($subdomain, '.')) {
            return null;
        }

        $map = config('domains.shop_subdomain_ids', []);
        if (! is_array($map)) {
            return null;
        }

        $shopId = (int) ($map[$subdomain] ?? 0);
        if ($shopId <= 0) {
            return null;
        }

        return Shop::query()->find($shopId);
    }
}
