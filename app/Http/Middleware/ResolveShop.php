<?php

namespace App\Http\Middleware;

use App\Models\Domain;
use App\Models\Shop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class ResolveShop
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestHost = strtolower(trim((string) $request->getHost()));
        Log::info('Resolving shop for request host: ' . $requestHost);
        $shop = null;

        if ($requestHost !== '') {
            $shop = Shop::query()
                ->where('domain_host', $requestHost)
                ->first();

            if (! $shop) {
                Log::info('No shop found for request host: ' . $requestHost);
                // Backward-compatible fallback for environments still using the legacy domains table.
                $shop = Domain::query()
                    ->with('shop')
                    ->whereRaw('LOWER(domain) = ?', [$requestHost])
                    ->first()?->shop;
            }
        }

        if (! $shop && app()->environment('local')) {
            $localShopId = config('admin.local_shop_id');

            if ($localShopId) {
                $shop = Shop::query()->find($localShopId);
            }
        }
        Log::info('ResolveShop debug', [
            'host' => $request->getHost(),
            'route_name' => optional($request->route())->getName(),
            'shop_found' => $shop?->id,
        ]);
        if (! $shop) {
            Log::error('ResolveShop aborting', [
                'host' => $request->getHost(),
                'route_name' => optional($request->route())->getName(),
            ]);
            abort(404, 'Shop not found.');
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        $isAccessRoute = in_array($routeName, ['shop.access.show', 'shop.access.verify'], true);

        if (! $request->is('api/*') && $shop->isRestrictedAccess() && ! $isAccessRoute) {
            $sessionKey = 'shop_access_granted_' . $shop->id;
            $isGranted = $request->hasSession() && (bool) $request->session()->get($sessionKey, false);

            if (! $isGranted) {
                if ($request->hasSession() && $this->shouldRememberIntendedUrl($request)) {
                    $request->session()->put('shop_access_intended_url', $request->fullUrl());
                }

                return redirect()->route('shop.access.show',  ['shop' => $request->route('shop')]);
            }
        }

        $request->attributes->set('shop', $shop);

        return $next($request);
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
}
