<?php

namespace App\Providers;

use App\AdminShopRouteId;
use App\Models\Shop;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Product;
use App\Models\Order;
use App\Models\AbuseUserEmail;
use App\Models\ActivityLog;
use App\Models\ShopLegalPage;
use App\Utils\Constants;
use App\Policies\ShopPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\SubCategoryPolicy;
use App\Policies\ProductPolicy;
use App\Policies\OrderPolicy;
use App\Policies\AbuseUserEmailPolicy;
use App\Policies\ActivityLogPolicy;
use App\Policies\ShopLegalPagePolicy;
use Illuminate\Support\ServiceProvider;
use App\Interfaces\ShopRepositoryInterface;
use App\Interfaces\DomainRepositoryInterface;
use App\Interfaces\CategoryRepositoryInterface;
use App\Interfaces\ProductOptionGroupRepositoryInterface;
use App\Interfaces\ProductOptionValueRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\OrderItemRepositoryInterface;
use App\Interfaces\ProductRepositoryInterface;
use App\Interfaces\SubCategoryRepositoryInterface;
use App\Interfaces\ShopLegalPageRepositoryInterface;
use App\Interfaces\AdminRepositoryInterface;

use App\Repositories\AdminRepository;
use App\Repositories\ShopRepository;
use App\Repositories\ProductRepository;
use App\Repositories\DomainRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductOptionGroupRepository;
use App\Repositories\ProductOptionValueRepository;
use App\Repositories\OrderRepository;
use App\Repositories\OrderItemRepository;
use App\Repositories\SubCategoryRepository;
use App\Repositories\ShopLegalPageRepository;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated as RedirectIfAuthenticatedMiddleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AdminRepositoryInterface::class,AdminRepository::class);
        $this->app->bind(ShopRepositoryInterface::class,ShopRepository::class);
        $this->app->bind(DomainRepositoryInterface::class,DomainRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class,CategoryRepository::class);
        $this->app->bind(ProductRepositoryInterface::class,ProductRepository::class);
        $this->app->bind(ProductOptionGroupRepositoryInterface::class,ProductOptionGroupRepository::class);
        $this->app->bind(ProductOptionValueRepositoryInterface::class,ProductOptionValueRepository::class);
        $this->app->bind(OrderRepositoryInterface::class,OrderRepository::class);
        $this->app->bind(OrderItemRepositoryInterface::class,OrderItemRepository::class);
        $this->app->bind(SubCategoryRepositoryInterface::class,SubCategoryRepository::class);
        $this->app->bind(ShopLegalPageRepositoryInterface::class, ShopLegalPageRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::define('viewLogViewer', function ($user) {
            return $user->role === Constants::USER_TYPE_SUPER_ADMIN;
        });

        $orderSubmitPerMinute = (int) env('ORDER_SUBMIT_RATE_LIMIT_PER_MINUTE', 3);
        $orderSubmitPerMinute = max(1, min(10000, $orderSubmitPerMinute));

        RateLimiter::for('order-submit', function (Request $request) use ($orderSubmitPerMinute) {
            $shopId = (string) data_get($request->attributes->get('shop'), 'id', 'unknown');
            $ip = (string) $request->ip();

            $key = $shopId . '|' . $ip;

            return Limit::perMinute($orderSubmitPerMinute)->by($key);
        });

        RateLimiter::for('stripe-create-checkout', function (Request $request) {
            $shopId = (string) data_get($request->attributes->get('shop'), 'id', 'unknown');
            $ip = (string) $request->ip();

            return Limit::perMinute(15)->by('stripe:create:' . $shopId . '|' . $ip);
        });

        RateLimiter::for('stripe-verify-checkout', function (Request $request) {
            $shopId = (string) data_get($request->attributes->get('shop'), 'id', 'unknown');
            $ip = (string) $request->ip();

            return Limit::perMinute(30)->by('stripe:verify:' . $shopId . '|' . $ip);
        });

        RateLimiter::for('stripe-fallback-verify', function (Request $request) {
            $shopId = (string) data_get($request->attributes->get('shop'), 'id', 'unknown');
            $ip = (string) $request->ip();
            $orderNumber = strtolower(trim((string) $request->route('order', 'unknown')));
            $checkoutSessionId = strtolower(trim((string) $request->input('checkout_session_id', 'unknown')));

            return Limit::perMinute(6)->by('stripe:fallback:verify:' . $shopId . '|' . $ip . '|' . $orderNumber . '|' . $checkoutSessionId);
        });

        RateLimiter::for('shop-access-verify', function (Request $request) {
            $ip = (string) $request->ip();
            $host = strtolower(trim((string) $request->getHost()));

            return Limit::perMinute(3)->by('shop:access:verify:' . $host . '|' . $ip);
        });
        Gate::policy(Shop::class, ShopPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(SubCategory::class, SubCategoryPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(AbuseUserEmail::class, AbuseUserEmailPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
        Gate::policy(ShopLegalPage::class, ShopLegalPagePolicy::class);

        RedirectIfAuthenticatedMiddleware::redirectUsing(function () {
            return route('dashboard.index');
        });

        Route::bind('shop', function ($value) {
            try {
                $shopId = AdminShopRouteId::decode($value, 'Invalid shop id.');
            } catch (\Throwable) {
                $user = auth()->user();

                if ($user && $user->role === Constants::USER_TYPE_SHOP_ADMIN && $user->shop_id) {
                    request()->attributes->set('invalid_shop_hash', true);
                    session()->flash('error', 'You are not authorized to access that page.');

                    return Shop::query()->findOrFail((int) $user->shop_id);
                }

                abort(404, 'Invalid shop id.');
            }

            return Shop::query()->findOrFail($shopId);
        });
    }
}
