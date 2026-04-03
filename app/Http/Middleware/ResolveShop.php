<?php

namespace App\Http\Middleware;

use App\Models\Domain;
use App\Models\Shop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveShop
{
    public function handle(Request $request, Closure $next): Response
    {
        $shop = null;

        if (app()->environment('production', 'staging')) {
            $shop = Domain::query()
                ->with('shop')
                ->where('domain', $request->getHost())
                ->first()?->shop;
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

        $request->attributes->set('shop', $shop);

        return $next($request);
    }
}
