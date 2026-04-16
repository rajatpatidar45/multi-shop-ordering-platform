<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Interfaces\ShopRepositoryInterface;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\SubCategory;
use App\Models\Shop;
use App\Utils\Constants;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ShopRepositoryInterface $shopRepository
    ) {
    }

    public function indexAction(Request $request): View
    {
        $user = Auth::user();
        $isSuperAdmin = $user->role === Constants::USER_TYPE_SUPER_ADMIN;
        $shops = collect();
        $selectedShop = null;
        $dashboardSummary = null;
        $selectedShopSummary = null;
        $shopDashboardData = null;

        if ($isSuperAdmin) {
            $shops = $this->shopRepository->forAdminList($user);
            $dashboardSummary = $this->buildGlobalSummary($shops);
        }

        $isContextShop = false;

        return view('admin.dashboard.index', compact('isSuperAdmin', 'shops', 'selectedShop', 'isContextShop', 'dashboardSummary', 'selectedShopSummary', 'shopDashboardData'));
    }

    public function shopAction(Request $request, Shop $shop): View
    {
        $user = Auth::user();
        $this->ensureShopContextAccess($shop);

        $isSuperAdmin = $user->role === Constants::USER_TYPE_SUPER_ADMIN;
        $shops = collect();
        $selectedShop = $this->shopRepository->findForDashboard((int) $shop->id);
        $isContextShop = true;
        $dashboardSummary = null;
        $shopDashboardData = null;

        abort_unless($selectedShop instanceof Shop, 404);
        $selectedShopSummary = $this->buildShopSummary($selectedShop);
        $shopDashboardData = $this->buildShopDashboardData($selectedShop);

        return view('admin.dashboard.index', compact('isSuperAdmin', 'shops', 'selectedShop', 'isContextShop', 'dashboardSummary', 'selectedShopSummary', 'shopDashboardData'));
    }

    private function ensureShopContextAccess(Shop $shop): void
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

    private function buildGlobalSummary($shops): array
    {
        $totalOrders = (int) $shops->sum('orders_count');
        $totalEarnings = (float) $shops->sum('orders_total_amount');

        return [
            'total_shops' => (int) $shops->count(),
            'active_shops' => (int) $shops->where('is_active', true)->count(),
            'total_categories' => (int) $shops->sum('categories_count'),
            'total_products' => (int) $shops->sum('products_count'),
            'total_orders' => $totalOrders,
            'total_earnings' => $totalEarnings,
            'avg_order_value' => $totalOrders > 0 ? round($totalEarnings / $totalOrders, 2) : 0.0,
        ];
    }

    private function buildShopSummary(Shop $shop): array
    {
        $totalOrders = (int) ($shop->orders_count ?? 0);
        $totalEarnings = (float) ($shop->orders_total_amount ?? 0);

        return [
            'categories' => (int) ($shop->categories_count ?? 0),
            'products' => (int) ($shop->products_count ?? 0),
            'active_products' => (int) ($shop->active_products_count ?? 0),
            'orders' => $totalOrders,
            'pending_orders' => (int) ($shop->pending_orders_count ?? 0),
            'total_earnings' => $totalEarnings,
            'avg_order_value' => $totalOrders > 0 ? round($totalEarnings / $totalOrders, 2) : 0.0,
        ];
    }

    private function buildShopDashboardData(Shop $shop): array
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $shopId = (int) $shop->id;

        $pendingStatuses = [
            OrderStatus::PENDING->value,
            OrderStatus::CONFIRMED->value,
            OrderStatus::PROCESSING->value,
        ];
        $ordersTodayCount = (int) Order::query()
            ->where('shop_id', $shopId)
            ->whereDate('created_at', $today)
            ->count();

        $pendingPickupCount = (int) Order::query()
            ->where('shop_id', $shopId)
            ->whereIn('status', $pendingStatuses)
            ->count();

        $activeProductsCount = (int) Product::query()
            ->where('shop_id', $shopId)
            ->where('is_active', true)
            ->count();

        $revenueToday = (float) Order::query()
            ->where('shop_id', $shopId)
            ->whereDate('created_at', $today)
            ->sum('total_price');

        $ordersLast24Hours = (int) Order::query()
            ->where('shop_id', $shopId)
            ->where('created_at', '>=', $now->copy()->subDay())
            ->count();

        $ordersLast7Days = (int) Order::query()
            ->where('shop_id', $shopId)
            ->where('created_at', '>=', $now->copy()->subDays(7))
            ->count();

        $ordersLastMonth = (int) Order::query()
            ->where('shop_id', $shopId)
            ->where('created_at', '>=', $now->copy()->subMonth())
            ->count();

        $totalOrders = (int) Order::query()
            ->where('shop_id', $shopId)
            ->count();

        $recentOrders = Order::query()
            ->where('shop_id', $shopId)
            ->withCount('items')
            ->latest('id')
            ->take(8)
            ->get();

        $upcomingPickups = Order::query()
            ->where('shop_id', $shopId)
            ->whereIn('status', $pendingStatuses)
            ->whereNotNull('pickup_info')
            ->where('pickup_info', '!=', '')
            ->latest('id')
            ->take(6)
            ->get();

        $topProducts = OrderItem::query()
            ->selectRaw('product_name_snapshot as name, SUM(quantity) as sold')
            ->whereHas('order', function ($query) use ($shopId, $today) {
                $query->where('shop_id', $shopId)
                    ->whereDate('created_at', $today);
            })
            ->groupBy('product_name_snapshot')
            ->orderByDesc('sold')
            ->take(6)
            ->get();

        $statusSummary = Order::query()
            ->selectRaw('LOWER(status) as status_key, COUNT(*) as total')
            ->where('shop_id', $shopId)
            ->groupByRaw('LOWER(status)')
            ->pluck('total', 'status_key');

        $productsWithoutImage = (int) Product::query()
            ->where('shop_id', $shopId)
            ->where(function ($query) {
                $query->whereNull('image')->orWhere('image', '');
            })
            ->count();

        $inactiveProducts = (int) Product::query()
            ->where('shop_id', $shopId)
            ->where('is_active', false)
            ->count();

        $ordersWithNotes = (int) Order::query()
            ->where('shop_id', $shopId)
            ->whereDate('created_at', $today)
            ->whereNotNull('notes')
            ->where('notes', '!=', '')
            ->count();

        $productsWithoutOptions = (int) Product::query()
            ->where('shop_id', $shopId)
            ->doesntHave('optionGroups')
            ->count();

        $subcategoryCount = (int) SubCategory::query()
            ->where('shop_id', $shopId)
            ->count();

        $optionGroupCount = (int) ProductOptionGroup::query()
            ->where('shop_id', $shopId)
            ->count();

        return [
            'stats' => [
                'orders_today' => $ordersTodayCount,
                'pending_pickup' => $pendingPickupCount,
                'active_products' => $activeProductsCount,
                'revenue_today' => $revenueToday,
            ],
            'order_comparison' => [
                'last_24_hours' => $ordersLast24Hours,
                'last_7_days' => $ordersLast7Days,
                'last_month' => $ordersLastMonth,
                'today' => $ordersTodayCount,
                'total' => $totalOrders,
            ],
            'recent_orders' => $recentOrders,
            'upcoming_pickups' => $upcomingPickups,
            'top_products' => $topProducts,
            'status_summary' => [
                'pending' => (int) ($statusSummary['pending'] ?? 0),
                'confirmed' => (int) ($statusSummary['confirmed'] ?? 0),
                'processing' => (int) ($statusSummary['processing'] ?? 0),
                'completed' => (int) ($statusSummary['completed'] ?? 0),
                'cancelled' => (int) ($statusSummary['cancelled'] ?? 0),
            ],
            'attention_items' => [
                'products_without_image' => $productsWithoutImage,
                'inactive_products' => $inactiveProducts,
                'orders_with_notes' => $ordersWithNotes,
                'products_without_options' => $productsWithoutOptions,
            ],
            'catalog_snapshot' => [
                'categories' => (int) ($shop->categories_count ?? 0),
                'subcategories' => $subcategoryCount,
                'option_groups' => $optionGroupCount,
                'inactive_products' => $inactiveProducts,
            ],
        ];
    }
}
