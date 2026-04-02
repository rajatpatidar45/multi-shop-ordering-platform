<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Utils\Constants;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminShopContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== Constants::USER_TYPE_SHOP_ADMIN) {
            return $next($request);
        }

        $assignedShopId = (int) $user->shop_id;

        abort_unless($assignedShopId > 0, 403, 'Shop admin is not assigned to a shop.');

        $routeName = $request->route()?->getName() ?? '';
        $routeShop = $request->route('shop');
        $routeShopId = $routeShop instanceof Shop
            ? (int) $routeShop->id
            : (is_numeric($routeShop) ? (int) $routeShop : null);

        $redirectRoutes = [
            'dashboard.index' => 'admin.shop.dashboard',
            'category.index' => 'admin.shop.category.index',
            'category.create' => 'admin.shop.category.create',
        ];

        if (! $routeShopId && isset($redirectRoutes[$routeName])) {
            return redirect()->route($redirectRoutes[$routeName], ['shop' => $assignedShopId]);
        }

        if ($routeShopId && $routeShopId !== $assignedShopId) {
            return redirect()->route('admin.shop.dashboard', ['shop' => $assignedShopId]);
        }

        return $next($request);
    }
}
