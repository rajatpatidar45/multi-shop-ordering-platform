<?php

namespace App\Http\Middleware;

use App\AdminShopRouteId;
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
        $assignedShopRouteValue = AdminShopRouteId::encode($assignedShopId, $user);

        abort_unless($assignedShopId > 0, 403, 'Shop admin is not assigned to a shop.');

        if ($request->attributes->get('invalid_shop_hash')) {
            $route = $request->route();
            $routeName = $route?->getName();
            $parameters = $route?->parameters() ?? [];
            $parameters['shop'] = $assignedShopRouteValue;

            if ($routeName) {
                return redirect()
                    ->route($routeName, $parameters)
                    ->with('error', 'You are not authorized to access that page.');
            }

            return redirect()
                ->route('admin.shop.dashboard', ['shop' => $assignedShopRouteValue])
                ->with('error', 'You are not authorized to access that page.');
        }

        $routeName = $request->route()?->getName() ?? '';
        $routeShop = $request->route('shop');
        $routeShopId = $routeShop instanceof Shop
            ? (int) $routeShop->id
            : (is_numeric($routeShop) ? (int) $routeShop : null);

        $redirectRoutes = [
            'dashboard.index' => 'admin.shop.dashboard',
            'category.index' => 'admin.shop.category.index',
            'category.create' => 'admin.shop.category.create',
            'subcategory.index' => 'admin.shop.subcategory.index',
            'subcategory.create' => 'admin.shop.subcategory.create',
            'product.index' => 'admin.shop.product.index',
            'product.create' => 'admin.shop.product.create',
            'order.index' => 'admin.shop.order.index',
            'order.data' => 'admin.shop.order.data',
            'abuse-user-email.index' => 'admin.shop.abuse-user-email.index',
            'abuse-user-email.data' => 'admin.shop.abuse-user-email.data',
            'activity-log.index' => 'admin.shop.activity-log.index',
            'activity-log.data' => 'admin.shop.activity-log.data',
        ];

        if (! $routeShopId && isset($redirectRoutes[$routeName])) {
            // Generic admin route for shop-admin: switch to same page in assigned shop context.
            return redirect()->route($redirectRoutes[$routeName], ['shop' => $assignedShopRouteValue]);
        }

        if ($routeShopId && $routeShopId !== $assignedShopId) {
            return redirect()
                ->route('admin.shop.dashboard', ['shop' => $assignedShopRouteValue])
                ->with('error', 'You are not authorized to access that page.');
        }

        return $next($request);
    }
}
