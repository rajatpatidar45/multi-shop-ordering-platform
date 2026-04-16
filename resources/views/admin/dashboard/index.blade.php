@extends('admin.layout.app')
@section('content')
    @php
        $selectedShopRouteValue = $selectedShop ? \App\AdminShopRouteId::encode($selectedShop, auth()->user()) : null;
        $formatCurrency = static fn ($amount) => '€ ' . number_format((float) $amount, 2, ',', '.');
    @endphp
    <div class="row">
        <div class="col-12">
            @if($isSuperAdmin && !$selectedShop)
                @php
                    $totalShopCount = (int) $shops->count();
                    $activeShopCount = (int) $shops->where('is_active', true)->count();
                    $noAdminShopCount = (int) $shops->filter(fn ($shop) => empty($shop->assigned_shop_admin_email))->count();
                    $issuesShopCount = (int) $shops->filter(function ($shop) {
                        return empty($shop->assigned_shop_admin_email)
                            || ! $shop->is_active
                            || (int) ($shop->pending_orders_count ?? 0) > 0;
                    })->count();
                @endphp
                <div class="card border-0 shadow-sm super-admin-dashboard-card">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                            <h2 class="mb-0">Dashboard</h2>
                            <a href="{{ route('shop.create') }}" class="btn btn-primary px-4">Add Shop</a>
                        </div>

                        @if(!empty($dashboardSummary))
                            <div class="row mb-4">
                                <div class="col-sm-6 col-lg-3 mb-3">
                                    <div class="super-admin-kpi-card">
                                        <div class="super-admin-kpi-icon">
                                            <i class="fa fa-euro-sign"></i>
                                        </div>
                                        <div class="super-admin-kpi-body">
                                            <div class="super-admin-kpi-value">{{ $formatCurrency($dashboardSummary['total_earnings']) }}</div>
                                            <div class="super-admin-kpi-label">Revenue</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3 mb-3">
                                    <div class="super-admin-kpi-card">
                                        <div class="super-admin-kpi-icon">
                                            <i class="fa fa-shopping-cart"></i>
                                        </div>
                                        <div class="super-admin-kpi-body">
                                            <div class="super-admin-kpi-value">{{ (int) $dashboardSummary['total_orders'] }}</div>
                                            <div class="super-admin-kpi-label">Orders</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3 mb-3">
                                    <div class="super-admin-kpi-card">
                                        <div class="super-admin-kpi-icon">
                                            <i class="fa fa-chart-line"></i>
                                        </div>
                                        <div class="super-admin-kpi-body">
                                            <div class="super-admin-kpi-value">{{ $formatCurrency($dashboardSummary['avg_order_value']) }}</div>
                                            <div class="super-admin-kpi-label">Avg Order</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3 mb-3">
                                    <div class="super-admin-kpi-card">
                                        <div class="super-admin-kpi-icon">
                                            <i class="fa fa-store"></i>
                                        </div>
                                        <div class="super-admin-kpi-body">
                                            <div class="super-admin-kpi-value">{{ (int) $dashboardSummary['active_shops'] }}</div>
                                            <div class="super-admin-kpi-label">Active Shops</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($totalShopCount > 0)
                            <div class="super-admin-toolbar mb-3">
                                <div class="super-admin-filter-tabs">
                                    <button type="button" class="super-admin-filter-tab is-active js-shop-filter" data-filter="all">All ({{ $totalShopCount }})</button>
                                    <button type="button" class="super-admin-filter-tab js-shop-filter" data-filter="active">Active ({{ $activeShopCount }})</button>
                                    <button type="button" class="super-admin-filter-tab js-shop-filter" data-filter="issues">Issues ({{ $issuesShopCount }})</button>
                                    <button type="button" class="super-admin-filter-tab js-shop-filter" data-filter="no-admin">No Admin ({{ $noAdminShopCount }})</button>
                                </div>
                                <div class="super-admin-toolbar-controls">
                                    <select id="super-admin-shop-scope" class="custom-select custom-select-sm" aria-label="Shop scope">
                                        <option value="all">All Shops</option>
                                        @foreach($shops as $shop)
                                            <option value="{{ $shop->id }}">{{ $shop->name }}</option>
                                        @endforeach
                                    </select>
                                    <select id="super-admin-sort" class="custom-select custom-select-sm" aria-label="Sort shops">
                                        <option value="revenue_desc" selected>Sort: Revenue</option>
                                        <option value="orders_desc">Sort: Orders</option>
                                        <option value="avg_desc">Sort: Avg Order</option>
                                        <option value="name_asc">Sort: Name</option>
                                    </select>
                                </div>
                            </div>

                            <div class="table-responsive super-admin-table-wrap">
                                <table class="table table-borderless super-admin-shop-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Shop</th>
                                            <th>Status</th>
                                            <th>Orders</th>
                                            <th>Revenue</th>
                                            <th>Avg Order</th>
                                            <th class="super-admin-issues-col">Issues</th>
                                            <th class="super-admin-action-col">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="super-admin-shop-body">
                                        @foreach($shops as $shop)
                                            @php
                                                $shopRouteValue = \App\AdminShopRouteId::encode($shop, auth()->user());
                                                $ordersCount = (int) ($shop->orders_count ?? 0);
                                                $shopRevenue = (float) ($shop->orders_total_amount ?? 0);
                                                $avgOrderValue = $ordersCount > 0 ? ($shopRevenue / $ordersCount) : 0;
                                                $hasNoAdmin = empty($shop->assigned_shop_admin_email);
                                                $pendingOrdersCount = (int) ($shop->pending_orders_count ?? 0);
                                                $hasIssues = $hasNoAdmin || ! $shop->is_active || $pendingOrdersCount > 0;
                                                $statusLabel = $hasNoAdmin ? 'No admin' : ($shop->is_active ? 'Active' : 'Inactive');
                                                $statusBadgeClass = $hasNoAdmin ? 'badge-warning' : ($shop->is_active ? 'badge-success' : 'badge-secondary');
                                            @endphp
                                            <tr class="super-admin-shop-row"
                                                data-shop-id="{{ $shop->id }}"
                                                data-filter-active="{{ $shop->is_active ? '1' : '0' }}"
                                                data-filter-no-admin="{{ $hasNoAdmin ? '1' : '0' }}"
                                                data-filter-issues="{{ $hasIssues ? '1' : '0' }}"
                                                data-sort-name="{{ strtolower($shop->name) }}"
                                                data-sort-orders="{{ $ordersCount }}"
                                                data-sort-revenue="{{ number_format($shopRevenue, 2, '.', '') }}"
                                                data-sort-avg="{{ number_format($avgOrderValue, 2, '.', '') }}">
                                                <td>
                                                    <div class="d-flex align-items-start">
                                                        <span class="shop-health-dot {{ (!$hasNoAdmin && $shop->is_active) ? 'is-good' : 'is-risk' }}">
                                                            <i class="fa {{ (!$hasNoAdmin && $shop->is_active) ? 'fa-check-circle' : 'fa-exclamation-circle' }}"></i>
                                                        </span>
                                                        <div>
                                                            <div class="super-admin-shop-name">{{ $shop->name }}</div>
                                                            <div class="super-admin-shop-subtext">{{ $hasNoAdmin ? 'No shop admin assigned' : $shop->assigned_shop_admin_email }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><span class="badge {{ $statusBadgeClass }}">{{ $statusLabel }}</span></td>
                                                <td>{{ $ordersCount }}</td>
                                                <td>{{ $formatCurrency($shopRevenue) }}</td>
                                                <td>{{ $formatCurrency($avgOrderValue) }}</td>
                                                <td class="super-admin-issues-col">
                                                    @if($hasNoAdmin)
                                                        <a href="{{ route('auth-user.index', ['shop_id' => $shop->id, 'open_create_admin' => 1]) }}" class="btn btn-sm btn-outline-primary">Assign Admin</a>
                                                    @elseif($pendingOrdersCount > 0)
                                                        <span class="badge badge-warning">{{ $pendingOrdersCount }} Pending</span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td class="super-admin-action-col">
                                                    <a href="{{ route('admin.shop.dashboard', $shopRouteValue) }}" class="btn btn-sm btn-primary">Open</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div id="super-admin-empty-state" class="alert alert-light border text-muted mt-3 mb-0 d-none">
                                No shops match this filter.
                            </div>
                        @else
                            <div class="alert alert-info mb-0">No shops found.</div>
                        @endif
                    </div>
                </div>
            @else
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                            <div>
                                <h2 class="mb-1">{{ $selectedShop?->name ?: 'Shop Dashboard' }}</h2>
                                @if($isSuperAdmin && !$selectedShop)
                                    <p class="text-muted mb-0">
                                        @if($selectedShop?->assigned_shop_admin_email)
                                            Shop Admin: {{ $selectedShop->assigned_shop_admin_email }}
                                        @else
                                            No shop admin assigned
                                        @endif
                                    </p>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap">
                                @if($isSuperAdmin)
                                    <a href="{{ route('dashboard.index') }}" class="btn btn-outline-secondary mr-2 mb-2">Back to main dashboard</a>
                                @endif
                            </div>
                        </div>

                        @if($selectedShop)
                            @php
                                $ordersTodayRoute = route('admin.shop.order.index', ['shop' => $selectedShopRouteValue, 'dashboard_filter' => 'orders_today']);
                                $pendingPickupRoute = route('admin.shop.order.index', ['shop' => $selectedShopRouteValue, 'dashboard_filter' => 'pending_pickup']);
                                $activeProductsRoute = route('admin.shop.product.index', ['shop' => $selectedShopRouteValue, 'status' => 'active']);
                                $revenueTodayRoute = $ordersTodayRoute;
                                $pendingOrdersRoute = route('admin.shop.order.index', ['shop' => $selectedShopRouteValue, 'status' => 'pending']);
                                $confirmedOrdersRoute = route('admin.shop.order.index', ['shop' => $selectedShopRouteValue, 'status' => 'confirmed']);
                                $processingOrdersRoute = route('admin.shop.order.index', ['shop' => $selectedShopRouteValue, 'status' => 'processing']);
                                $completedOrdersRoute = route('admin.shop.order.index', ['shop' => $selectedShopRouteValue, 'status' => 'completed']);
                                $cancelledOrdersRoute = route('admin.shop.order.index', ['shop' => $selectedShopRouteValue, 'status' => 'cancelled']);
                                $productsWithoutImageRoute = route('admin.shop.product.index', ['shop' => $selectedShopRouteValue, 'dashboard_filter' => 'without_image']);
                                $inactiveProductsRoute = route('admin.shop.product.index', ['shop' => $selectedShopRouteValue, 'status' => 'inactive']);
                                $ordersWithNotesRoute = route('admin.shop.order.index', ['shop' => $selectedShopRouteValue, 'dashboard_filter' => 'orders_with_notes']);
                                $productsWithoutOptionsRoute = route('admin.shop.product.index', ['shop' => $selectedShopRouteValue, 'dashboard_filter' => 'without_options']);
                                $categoriesRoute = route('admin.shop.category.index', $selectedShopRouteValue);
                                $subcategoriesRoute = route('admin.shop.subcategory.index', $selectedShopRouteValue);
                                $optionGroupsRoute = route('admin.shop.product.index', ['shop' => $selectedShopRouteValue, 'dashboard_filter' => 'with_options']);
                            @endphp
                            <div class="row mb-4">
                                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                                    <a href="{{ $ordersTodayRoute }}" class="small-box bg-info dashboard-kpi-link">
                                        <div class="inner">
                                            <h3>{{ (int) data_get($shopDashboardData, 'stats.orders_today', 0) }}</h3>
                                            <p>Orders Today</p>
                                        </div>
                                        <div class="icon"><i class="fa fa-shopping-bag"></i></div>
                                        <div class="small-box-footer text-white">Open orders table <i class="fa fa-arrow-circle-right"></i></div>
                                    </a>
                                </div>
                                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                                    <a href="{{ $pendingPickupRoute }}" class="small-box bg-warning dashboard-kpi-link text-white">
                                        <div class="inner">
                                            <h3>{{ (int) data_get($shopDashboardData, 'stats.pending_pickup', 0) }}</h3>
                                            <p>Pending Pickup</p>
                                        </div>
                                        <div class="icon"><i class="fa fa-clock"></i></div>
                                        <div class="small-box-footer text-white">Open pending orders <i class="fa fa-arrow-circle-right"></i></div>
                                    </a>
                                </div>
                                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                                    <a href="{{ $activeProductsRoute }}" class="small-box bg-success dashboard-kpi-link">
                                        <div class="inner">
                                            <h3>{{ (int) data_get($shopDashboardData, 'stats.active_products', 0) }}</h3>
                                            <p>Active Products</p>
                                        </div>
                                        <div class="icon"><i class="fa fa-box-open"></i></div>
                                        <div class="small-box-footer text-white">Open active products <i class="fa fa-arrow-circle-right"></i></div>
                                    </a>
                                </div>
                                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                                    <a href="{{ $revenueTodayRoute }}" class="small-box bg-danger dashboard-kpi-link">
                                        <div class="inner">
                                            <h3>{{ $formatCurrency(data_get($shopDashboardData, 'stats.revenue_today', 0)) }}</h3>
                                            <p>Revenue Today</p>
                                        </div>
                                        <div class="icon"><i class="fa fa-euro-sign"></i></div>
                                        <div class="small-box-footer text-white">Open today's orders <i class="fa fa-arrow-circle-right"></i></div>
                                    </a>
                                </div>
                            </div>

                            <div class="card border border-light mb-4">
                                <div class="card-header">
                                    <h3 class="card-title font-weight-bold mb-0">
                                        <i class="fa fa-chart-line mr-2 text-primary"></i>Order Comparison
                                    </h3>
                                </div>
                                <div class="card-body">
                                    @php
                                        $comparison = data_get($shopDashboardData, 'order_comparison', []);
                                    @endphp
                                    <div class="row">
                                        <div class="col-lg col-md-4 col-6 mb-3">
                                            <div class="dashboard-mini-stat">
                                                <small>Last 24 Hours</small>
                                                <strong>{{ (int) ($comparison['last_24_hours'] ?? 0) }}</strong>
                                            </div>
                                        </div>
                                        <div class="col-lg col-md-4 col-6 mb-3">
                                            <div class="dashboard-mini-stat">
                                                <small>Last 7 Days</small>
                                                <strong>{{ (int) ($comparison['last_7_days'] ?? 0) }}</strong>
                                            </div>
                                        </div>
                                        <div class="col-lg col-md-4 col-6 mb-3">
                                            <div class="dashboard-mini-stat">
                                                <small>Last Month</small>
                                                <strong>{{ (int) ($comparison['last_month'] ?? 0) }}</strong>
                                            </div>
                                        </div>
                                        <div class="col-lg col-md-6 col-6 mb-3">
                                            <div class="dashboard-mini-stat">
                                                <small>Today</small>
                                                <strong>{{ (int) ($comparison['today'] ?? 0) }}</strong>
                                            </div>
                                        </div>
                                        <div class="col-lg col-md-6 col-12 mb-3">
                                            <div class="dashboard-mini-stat">
                                                <small>Total Orders</small>
                                                <strong>{{ (int) ($comparison['total'] ?? 0) }}</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-xl-8">
                                    <div class="card border border-light mb-4">
                                        <div class="card-header d-flex justify-content-between align-items-center position-relative ">
                                            <h3 class="card-title font-weight-bold mb-0"><i class="fa fa-shopping-cart mr-2 text-primary"></i>Recent Orders</h3>
                                            <a href="{{ route('admin.shop.order.index', $selectedShopRouteValue) }}" class="btn btn-sm btn-outline-secondary position-absolute right-20">View All</a>
                                        </div>
                                        <div class="card-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-striped mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Order</th>
                                                            <th>Customer</th>
                                                            <th>Items</th>
                                                            <th>Pickup</th>
                                                            <th>Total</th>
                                                            <th>Status</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse(data_get($shopDashboardData, 'recent_orders', collect()) as $order)
                                                            @php
                                                                $status = strtolower((string) $order->status);
                                                                $badgeClass = match ($status) {
                                                                    'completed' => 'badge-success',
                                                                    'processing', 'confirmed' => 'badge-warning',
                                                                    'cancelled' => 'badge-danger',
                                                                    default => 'badge-primary',
                                                                };
                                                            @endphp
                                                            <tr>
                                                                <td class="font-weight-bold">{{ $order->order_number }}</td>
                                                                <td>{{ $order->customer_name }}</td>
                                                                <td>{{ (int) $order->items_count }}</td>
                                                                <td>{{ $order->pickup_info ?: '' }}</td>
                                                                <td>{{ $formatCurrency($order->total_price) }}</td>
                                                                <td><span class="badge {{ $badgeClass }}">{{ ucfirst($order->status) }}</span></td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="6" class="text-center text-muted py-4">No recent orders</td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card border border-light mb-4">
                                                <div class="card-header">
                                                    <h3 class="card-title font-weight-bold mb-0"><i class="fa fa-clock mr-2 text-warning"></i>Upcoming Pickups</h3>
                                                </div>
                                                <div class="card-body">
                                                    @forelse(data_get($shopDashboardData, 'upcoming_pickups', collect()) as $pickup)
                                                        <div class="dashboard-list-row">
                                                            <div>
                                                                <div class="font-weight-bold">{{ $pickup->pickup_info }}</div>
                                                                <div class="text-muted text-sm">{{ $pickup->customer_name }}</div>
                                                            </div>
                                                            <span class="badge badge-warning">{{ ucfirst($pickup->status) }}</span>
                                                        </div>
                                                    @empty
                                                        <div class="text-muted">No upcoming pickups.</div>
                                                    @endforelse
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card border border-light mb-4">
                                                <div class="card-header">
                                                    <h3 class="card-title font-weight-bold mb-0"><i class="fa fa-fire mr-2 text-danger"></i>Top Products Today</h3>
                                                </div>
                                                <div class="card-body">
                                                    @forelse(data_get($shopDashboardData, 'top_products', collect()) as $product)
                                                        <div class="dashboard-list-row">
                                                            <span class="font-weight-medium">{{ $product->name }}</span>
                                                            <span class="badge badge-success">{{ (int) $product->sold }} sold</span>
                                                        </div>
                                                    @empty
                                                        <div class="text-muted">No product sales today.</div>
                                                    @endforelse
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-xl-4">
                                    <div class="card border border-light mb-4">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold mb-0"><i class="fa fa-chart-pie mr-2 text-info"></i>Order Status Summary</h3>
                                        </div>
                                        <div class="card-body">
                                            @php
                                                $statusSummary = data_get($shopDashboardData, 'status_summary', []);
                                                $statusItems = [
                                                    ['label' => 'Pending', 'count' => (int) ($statusSummary['pending'] ?? 0), 'badge' => 'badge-primary', 'route' => $pendingOrdersRoute],
                                                    ['label' => 'Confirmed', 'count' => (int) ($statusSummary['confirmed'] ?? 0), 'badge' => 'badge-info', 'route' => $confirmedOrdersRoute],
                                                    ['label' => 'Processing', 'count' => (int) ($statusSummary['processing'] ?? 0), 'badge' => 'badge-warning', 'route' => $processingOrdersRoute],
                                                    ['label' => 'Completed', 'count' => (int) ($statusSummary['completed'] ?? 0), 'badge' => 'badge-secondary', 'route' => $completedOrdersRoute],
                                                    ['label' => 'Cancelled', 'count' => (int) ($statusSummary['cancelled'] ?? 0), 'badge' => 'badge-danger', 'route' => $cancelledOrdersRoute],
                                                ];
                                            @endphp
                                            @foreach($statusItems as $item)
                                                @if($item['count'] > 0)
                                                    <a href="{{ $item['route'] }}" class="dashboard-list-row dashboard-list-row-link">
                                                        <span>{{ $item['label'] }}</span>
                                                        <span class="badge {{ $item['badge'] }}">{{ $item['count'] }}</span>
                                                    </a>
                                                @else
                                                    <div class="dashboard-list-row dashboard-list-row-disabled">
                                                        <span>{{ $item['label'] }}</span>
                                                        <span class="badge {{ $item['badge'] }}">{{ $item['count'] }}</span>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="card border border-light mb-4">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold mb-0"><i class="fa fa-exclamation-triangle mr-2 text-danger"></i>Attention Needed</h3>
                                        </div>
                                        <div class="card-body">
                                            @php
                                                $attention = data_get($shopDashboardData, 'attention_items', []);
                                                $attentionItems = [
                                                    ['label' => 'Products without image', 'count' => (int) ($attention['products_without_image'] ?? 0), 'badge' => 'badge-warning', 'route' => $productsWithoutImageRoute],
                                                    ['label' => 'Inactive products', 'count' => (int) ($attention['inactive_products'] ?? 0), 'badge' => 'badge-secondary', 'route' => $inactiveProductsRoute],
                                                    ['label' => 'Orders with notes', 'count' => (int) ($attention['orders_with_notes'] ?? 0), 'badge' => 'badge-info', 'route' => $ordersWithNotesRoute],
                                                    ['label' => 'Products without options', 'count' => (int) ($attention['products_without_options'] ?? 0), 'badge' => 'badge-danger', 'route' => $productsWithoutOptionsRoute],
                                                ];
                                            @endphp
                                            @foreach($attentionItems as $item)
                                                @if($item['count'] > 0)
                                                    <a href="{{ $item['route'] }}" class="dashboard-list-row dashboard-list-row-link">
                                                        <span>{{ $item['label'] }}</span>
                                                        <span class="badge {{ $item['badge'] }}">{{ $item['count'] }}</span>
                                                    </a>
                                                @else
                                                    <div class="dashboard-list-row dashboard-list-row-disabled">
                                                        <span>{{ $item['label'] }}</span>
                                                        <span class="badge {{ $item['badge'] }}">{{ $item['count'] }}</span>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="card border border-light mb-4">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold mb-0"><i class="fa fa-layer-group mr-2 text-success"></i>Catalog Snapshot</h3>
                                        </div>
                                        <div class="card-body">
                                            @php
                                                $catalog = data_get($shopDashboardData, 'catalog_snapshot', []);
                                                $catalogItems = [
                                                    ['label' => 'Categories', 'count' => (int) ($catalog['categories'] ?? 0), 'route' => $categoriesRoute],
                                                    ['label' => 'Subcategories', 'count' => (int) ($catalog['subcategories'] ?? 0), 'route' => $subcategoriesRoute],
                                                    ['label' => 'Option Groups', 'count' => (int) ($catalog['option_groups'] ?? 0), 'route' => $optionGroupsRoute],
                                                    ['label' => 'Inactive Products', 'count' => (int) ($catalog['inactive_products'] ?? 0), 'route' => $inactiveProductsRoute],
                                                ];
                                            @endphp
                                            <div class="row">
                                                @foreach($catalogItems as $item)
                                                    <div class="col-6 mb-3">
                                                        @if($item['count'] > 0)
                                                            <a href="{{ $item['route'] }}" class="dashboard-mini-stat dashboard-mini-stat-link">
                                                                <small>{{ $item['label'] }}</small>
                                                                <strong>{{ $item['count'] }}</strong>
                                                            </a>
                                                        @else
                                                            <div class="dashboard-mini-stat dashboard-mini-stat-disabled">
                                                                <small>{{ $item['label'] }}</small>
                                                                <strong>{{ $item['count'] }}</strong>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning mb-0">No shop is assigned to this user.</div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('page-styles')
    <style>
        .super-admin-kpi-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            background: #fff;
            min-height: 86px;
        }

        .super-admin-kpi-icon {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e8eefc;
            color: #2563eb;
            font-size: 13px;
            flex-shrink: 0;
        }

        .super-admin-kpi-value {
            font-size: 30px;
            line-height: 1.2;
            font-weight: 700;
            color: #111827;
        }

        .super-admin-kpi-label {
            color: #6b7280;
            font-size: 14px;
            font-weight: 600;
        }

        .super-admin-toolbar {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .super-admin-filter-tabs {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .super-admin-filter-tab {
            border: 0;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 15px;
            font-weight: 600;
            color: #6b7280;
            background: #f3f4f6;
        }

        .super-admin-filter-tab.is-active {
            background: #e5e7eb;
            color: #111827;
        }

        .super-admin-toolbar-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .super-admin-toolbar-controls .custom-select {
            min-width: 160px;
            border-radius: 8px;
        }

        .super-admin-table-wrap {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            overflow: auto;
        }

        .super-admin-shop-table thead th {
            color: #6b7280;
            font-weight: 700;
            font-size: 14px;
            border-bottom: 1px solid #e5e7eb;
            padding: 14px 12px;
            white-space: nowrap;
        }

        .super-admin-shop-table tbody td {
            padding: 14px 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .super-admin-shop-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .super-admin-shop-table .super-admin-issues-col {
            width: 170px;
            white-space: nowrap;
        }

        .super-admin-shop-table .super-admin-action-col {
            width: 110px;
            white-space: nowrap;
            text-align: left;
        }

        .dashboard-list-row-link {
            display: flex;
            color: inherit;
            text-decoration: none !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }

        .dashboard-list-row-link:hover,
        .dashboard-list-row-link:focus {
            color: inherit;
            text-decoration: none !important;
            border-color: #cbd5e1;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.08);
            transform: translateY(-1px);
        }

        .dashboard-list-row-disabled {
            opacity: 0.75;
            cursor: not-allowed;
        }

        .dashboard-mini-stat-link {
            display: block;
            color: inherit;
            text-decoration: none !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }

        .dashboard-mini-stat-link:hover,
        .dashboard-mini-stat-link:focus {
            color: inherit;
            text-decoration: none !important;
            border-color: #cbd5e1;
            box-shadow: 0 10px 20px rgba(15, 23, 42, 0.08);
            transform: translateY(-1px);
        }

        .dashboard-mini-stat-disabled {
            opacity: 0.75;
            cursor: not-allowed;
        }

        .super-admin-shop-name {
            font-weight: 700;
            color: #111827;
            line-height: 1.25;
        }

        .super-admin-shop-subtext {
            margin-top: 2px;
            color: #6b7280;
            font-size: 13px;
            line-height: 1.2;
        }

        .shop-health-dot {
            margin-right: 10px;
            margin-top: 1px;
            font-size: 15px;
        }

        .shop-health-dot.is-good {
            color: #16a34a;
        }

        .shop-health-dot.is-risk {
            color: #dc2626;
        }

        @media (max-width: 767.98px) {
            .super-admin-toolbar-controls {
                width: 100%;
                justify-content: space-between;
            }

            .super-admin-toolbar-controls .custom-select {
                min-width: 0;
                width: 49%;
            }
        }
    </style>
@endpush

@push('page-scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const body = document.getElementById('super-admin-shop-body');
            if (!body) {
                return;
            }

            const rows = Array.from(body.querySelectorAll('.super-admin-shop-row'));
            const filterButtons = Array.from(document.querySelectorAll('.js-shop-filter'));
            const sortSelect = document.getElementById('super-admin-sort');
            const shopScopeSelect = document.getElementById('super-admin-shop-scope');
            const emptyState = document.getElementById('super-admin-empty-state');
            let activeFilter = 'all';

            function matchesFilter(row, filter, shopScope) {
                if (shopScope && shopScope !== 'all' && String(row.dataset.shopId) !== String(shopScope)) {
                    return false;
                }

                if (filter === 'active') {
                    return row.dataset.filterActive === '1';
                }

                if (filter === 'issues') {
                    return row.dataset.filterIssues === '1';
                }

                if (filter === 'no-admin') {
                    return row.dataset.filterNoAdmin === '1';
                }

                return true;
            }

            function compareRows(left, right, sortValue) {
                if (sortValue === 'orders_desc') {
                    return Number(right.dataset.sortOrders) - Number(left.dataset.sortOrders);
                }

                if (sortValue === 'avg_desc') {
                    return Number(right.dataset.sortAvg) - Number(left.dataset.sortAvg);
                }

                if (sortValue === 'name_asc') {
                    return String(left.dataset.sortName || '').localeCompare(String(right.dataset.sortName || ''));
                }

                return Number(right.dataset.sortRevenue) - Number(left.dataset.sortRevenue);
            }

            function renderRows() {
                const sortValue = sortSelect ? sortSelect.value : 'revenue_desc';
                const selectedShopScope = shopScopeSelect ? shopScopeSelect.value : 'all';
                const visibleRows = rows
                    .filter((row) => matchesFilter(row, activeFilter, selectedShopScope))
                    .sort((left, right) => compareRows(left, right, sortValue));

                rows.forEach((row) => row.classList.add('d-none'));

                visibleRows.forEach((row) => {
                    row.classList.remove('d-none');
                    body.appendChild(row);
                });

                if (emptyState) {
                    emptyState.classList.toggle('d-none', visibleRows.length > 0);
                }
            }

            filterButtons.forEach((button) => {
                button.addEventListener('click', function () {
                    activeFilter = this.dataset.filter || 'all';
                    filterButtons.forEach((item) => item.classList.remove('is-active'));
                    this.classList.add('is-active');
                    renderRows();
                });
            });

            if (sortSelect) {
                sortSelect.addEventListener('change', renderRows);
            }

            if (shopScopeSelect) {
                shopScopeSelect.addEventListener('change', renderRows);
            }

            renderRows();
        });
    </script>
@endpush
