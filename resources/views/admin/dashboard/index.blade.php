@extends('admin.layout.app')
@section('content')
    @php
        $selectedShopRouteValue = $selectedShop ? \App\AdminShopRouteId::encode($selectedShop, auth()->user()) : null;
        $formatCurrency = static fn ($amount) => '€ ' . number_format((float) $amount, 2);
    @endphp
    <div class="row">
        <div class="col-12">
            @if($isSuperAdmin && !$selectedShop)
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                            <div>
                                <h2 class="mb-1">Dashboard</h2>
                                <p class="text-muted mb-0">Select a shop to enter its admin area.</p>
                            </div>
                            <a href="{{ route('shop.create') }}" class="btn btn-primary">Add Shop</a>
                        </div>

                        @if(!empty($dashboardSummary))
                            <div class="row mb-4">
                                <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
                                    <div class="dashboard-summary-card">
                                        <span class="dashboard-summary-label">Shops</span>
                                        <span class="dashboard-summary-value">{{ $dashboardSummary['total_shops'] }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
                                    <div class="dashboard-summary-card">
                                        <span class="dashboard-summary-label">Active Shops</span>
                                        <span class="dashboard-summary-value">{{ $dashboardSummary['active_shops'] }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
                                    <div class="dashboard-summary-card">
                                        <span class="dashboard-summary-label">Categories</span>
                                        <span class="dashboard-summary-value">{{ $dashboardSummary['total_categories'] }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
                                    <div class="dashboard-summary-card">
                                        <span class="dashboard-summary-label">Products</span>
                                        <span class="dashboard-summary-value">{{ $dashboardSummary['total_products'] }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
                                    <div class="dashboard-summary-card">
                                        <span class="dashboard-summary-label">Orders</span>
                                        <span class="dashboard-summary-value">{{ $dashboardSummary['total_orders'] }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
                                    <div class="dashboard-summary-card dashboard-summary-card--highlight">
                                        <span class="dashboard-summary-label">Total Earnings</span>
                                        <span class="dashboard-summary-value">{{ $formatCurrency($dashboardSummary['total_earnings']) }}</span>
                                        <small class="dashboard-summary-footnote">Avg Order {{ $formatCurrency($dashboardSummary['avg_order_value']) }}</small>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="row">
                            @forelse($shops as $shop)
                                @php
                                    $shopRouteValue = \App\AdminShopRouteId::encode($shop, auth()->user());
                                @endphp
                                <div class="col-sm-12 col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm dashboard-shop-card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                @if($isSuperAdmin)
                                                    <div>
                                                        <h4 class="mb-1">{{ $shop->name }}</h4>
                                                        <p class="text-muted mb-0">
                                                            {{ $shop->assigned_shop_admin_email ?: 'No shop admin assigned' }}
                                                        </p>
                                                    </div>
                                                @endif
                                                <span class="badge {{ $shop->is_active ? 'badge-success' : 'badge-danger' }}">
                                                    {{ $shop->is_active ? 'Active' : 'Inactive' }}
                                                </span>
                                            </div>

                                            <div class="dashboard-metric-grid">
                                                <a href="{{ route('admin.shop.category.index', $shopRouteValue) }}"
                                                    class="dashboard-metric-box dashboard-metric-link text-decoration-none">
                                                    <span class="dashboard-metric-value">{{ $shop->categories_count }}</span>
                                                    <span class="dashboard-metric-label">Categories</span>
                                                </a>
                                                <a href="{{ route('admin.shop.product.index', $shopRouteValue) }}"
                                                    class="dashboard-metric-box dashboard-metric-link text-decoration-none">
                                                    <span class="dashboard-metric-value">{{ $shop->products_count }}</span>
                                                    <span class="dashboard-metric-label">Products</span>
                                                </a>
                                                <a href="{{ route('admin.shop.order.index', $shopRouteValue) }}"
                                                    class="dashboard-metric-box dashboard-metric-link text-decoration-none">
                                                    <span class="dashboard-metric-value">{{ $shop->orders_count }}</span>
                                                    <span class="dashboard-metric-label">Orders</span>
                                                </a>
                                            </div>

                                            <div class="dashboard-shop-extra">
                                                <div class="dashboard-shop-extra-item">
                                                    <span>Total Earnings</span>
                                                    <strong>{{ $formatCurrency($shop->orders_total_amount ?? 0) }}</strong>
                                                </div>
                                                <div class="dashboard-shop-extra-item">
                                                    <span>Avg Order</span>
                                                    <strong>{{ $formatCurrency(($shop->orders_count ?? 0) > 0 ? (($shop->orders_total_amount ?? 0) / $shop->orders_count) : 0) }}</strong>
                                                </div>
                                                <div class="dashboard-shop-extra-item">
                                                    <span>Pending Orders</span>
                                                    <strong>{{ (int) ($shop->pending_orders_count ?? 0) }}</strong>
                                                </div>
                                            </div>

                                            <div class="dashboard-shop-card-footer">
                                                <a href="{{ route('admin.shop.dashboard', $shopRouteValue) }}" class="text-decoration-none">
                                                    <span>Open Shop Dashboard</span>
                                                    <i class="fa fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12">
                                    <div class="alert alert-info mb-0">No shops found.</div>
                                </div>
                            @endforelse
                        </div>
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
                            @endphp
                            <div class="row mb-4">
                                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                                    <a href="{{ $ordersTodayRoute }}" class="small-box bg-info dashboard-kpi-link">
                                        <div class="inner">
                                            <h3>{{ (int) data_get($shopDashboardData, 'stats.orders_today', 0) }}</h3>
                                            <p>Orders Today</p>
                                        </div>
                                        <div class="icon"><i class="fa fa-shopping-bag"></i></div>
                                        <div class="small-box-footer">Open orders table <i class="fa fa-arrow-circle-right"></i></div>
                                    </a>
                                </div>
                                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                                    <a href="{{ $pendingPickupRoute }}" class="small-box bg-warning dashboard-kpi-link">
                                        <div class="inner">
                                            <h3>{{ (int) data_get($shopDashboardData, 'stats.pending_pickup', 0) }}</h3>
                                            <p>Pending Pickup</p>
                                        </div>
                                        <div class="icon"><i class="fa fa-clock"></i></div>
                                        <div class="small-box-footer">Open pending orders <i class="fa fa-arrow-circle-right"></i></div>
                                    </a>
                                </div>
                                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                                    <a href="{{ $activeProductsRoute }}" class="small-box bg-success dashboard-kpi-link">
                                        <div class="inner">
                                            <h3>{{ (int) data_get($shopDashboardData, 'stats.active_products', 0) }}</h3>
                                            <p>Active Products</p>
                                        </div>
                                        <div class="icon"><i class="fa fa-box-open"></i></div>
                                        <div class="small-box-footer">Open active products <i class="fa fa-arrow-circle-right"></i></div>
                                    </a>
                                </div>
                                <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                                    <a href="{{ $revenueTodayRoute }}" class="small-box bg-danger dashboard-kpi-link">
                                        <div class="inner">
                                            <h3>{{ $formatCurrency(data_get($shopDashboardData, 'stats.revenue_today', 0)) }}</h3>
                                            <p>Revenue Today</p>
                                        </div>
                                        <div class="icon"><i class="fa fa-euro-sign"></i></div>
                                        <div class="small-box-footer">Open today's orders <i class="fa fa-arrow-circle-right"></i></div>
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
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h3 class="card-title font-weight-bold mb-0"><i class="fa fa-shopping-cart mr-2 text-primary"></i>Recent Orders</h3>
                                            <a href="{{ route('admin.shop.order.index', $selectedShopRouteValue) }}" class="btn btn-sm btn-outline-secondary">View All</a>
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
                                                                    'completed', 'ready' => 'badge-success',
                                                                    'preparing', 'confirmed' => 'badge-warning',
                                                                    'cancelled' => 'badge-danger',
                                                                    default => 'badge-primary',
                                                                };
                                                            @endphp
                                                            <tr>
                                                                <td class="font-weight-bold">{{ $order->order_number }}</td>
                                                                <td>{{ $order->customer_name }}</td>
                                                                <td>{{ (int) $order->items_count }}</td>
                                                                <td>{{ $order->pickup_info ?: '-' }}</td>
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
                                            @endphp
                                            <div class="dashboard-list-row"><span>New</span><span class="badge badge-primary">{{ (int) ($statusSummary['new'] ?? 0) }}</span></div>
                                            <div class="dashboard-list-row"><span>Preparing</span><span class="badge badge-warning">{{ (int) ($statusSummary['preparing'] ?? 0) }}</span></div>
                                            <div class="dashboard-list-row"><span>Ready</span><span class="badge badge-success">{{ (int) ($statusSummary['ready'] ?? 0) }}</span></div>
                                            <div class="dashboard-list-row"><span>Completed</span><span class="badge badge-secondary">{{ (int) ($statusSummary['completed'] ?? 0) }}</span></div>
                                        </div>
                                    </div>

                                    <div class="card border border-light mb-4">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold mb-0"><i class="fa fa-exclamation-triangle mr-2 text-danger"></i>Attention Needed</h3>
                                        </div>
                                        <div class="card-body">
                                            @php
                                                $attention = data_get($shopDashboardData, 'attention_items', []);
                                            @endphp
                                            <div class="dashboard-list-row"><span>Products without image</span><span class="badge badge-warning">{{ (int) ($attention['products_without_image'] ?? 0) }}</span></div>
                                            <div class="dashboard-list-row"><span>Inactive products</span><span class="badge badge-secondary">{{ (int) ($attention['inactive_products'] ?? 0) }}</span></div>
                                            <div class="dashboard-list-row"><span>Orders with notes</span><span class="badge badge-info">{{ (int) ($attention['orders_with_notes'] ?? 0) }}</span></div>
                                            <div class="dashboard-list-row"><span>Products without options</span><span class="badge badge-danger">{{ (int) ($attention['products_without_options'] ?? 0) }}</span></div>
                                        </div>
                                    </div>

                                    <div class="card border border-light mb-4">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold mb-0"><i class="fa fa-layer-group mr-2 text-success"></i>Catalog Snapshot</h3>
                                        </div>
                                        <div class="card-body">
                                            @php
                                                $catalog = data_get($shopDashboardData, 'catalog_snapshot', []);
                                            @endphp
                                            <div class="row">
                                                <div class="col-6 mb-3">
                                                    <div class="dashboard-mini-stat">
                                                        <small>Categories</small>
                                                        <strong>{{ (int) ($catalog['categories'] ?? 0) }}</strong>
                                                    </div>
                                                </div>
                                                <div class="col-6 mb-3">
                                                    <div class="dashboard-mini-stat">
                                                        <small>Subcategories</small>
                                                        <strong>{{ (int) ($catalog['subcategories'] ?? 0) }}</strong>
                                                    </div>
                                                </div>
                                                <div class="col-6 mb-3">
                                                    <div class="dashboard-mini-stat">
                                                        <small>Option Groups</small>
                                                        <strong>{{ (int) ($catalog['option_groups'] ?? 0) }}</strong>
                                                    </div>
                                                </div>
                                                <div class="col-6 mb-3">
                                                    <div class="dashboard-mini-stat">
                                                        <small>Inactive Products</small>
                                                        <strong>{{ (int) ($catalog['inactive_products'] ?? 0) }}</strong>
                                                    </div>
                                                </div>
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

@section('scripts')
    <style>
        .dashboard-shop-card {
            border-radius: 18px;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .dashboard-shop-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 1rem 2rem rgba(15, 23, 42, 0.08) !important;
        }

        .dashboard-metric-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-top: 18px;
        }

        .dashboard-summary-card {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #f8fafc;
            padding: 14px 16px;
            height: 100%;
        }

        .dashboard-summary-card--highlight,
        .dashboard-stat-card--highlight {
            border-color: #bfdbfe;
            background: #eff6ff;
        }

        .dashboard-summary-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: .02em;
        }

        .dashboard-summary-value {
            display: block;
            font-size: 1.3rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.1;
        }

        .dashboard-summary-footnote {
            display: block;
            margin-top: 5px;
            color: #64748b;
            font-size: 0.78rem;
        }

        .dashboard-metric-link {
            color: #111827;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .dashboard-metric-link:hover {
            color: #111827;
            border-color: #cbd5e1;
            background: #f1f5f9;
        }

        .dashboard-metric-box,
        .dashboard-stat-card {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px;
        }

        .dashboard-metric-value,
        .dashboard-stat-value {
            display: block;
            font-size: 1.75rem;
            font-weight: 700;
            color: #111827;
        }

        .dashboard-metric-label,
        .dashboard-stat-label {
            display: block;
            color: #6b7280;
            font-size: 0.92rem;
            margin-top: 4px;
        }

        .dashboard-shop-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #1d4ed8;
            font-weight: 600;
            margin-top: 22px;
        }

        .dashboard-shop-card-footer a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #1d4ed8;
        }

        .dashboard-shop-extra {
            margin-top: 14px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }

        .dashboard-shop-extra-item {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 10px;
            background: #fff;
        }

        .dashboard-shop-extra-item span {
            display: block;
            font-size: .75rem;
            color: #64748b;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: .02em;
        }

        .dashboard-shop-extra-item strong {
            color: #0f172a;
            font-size: .95rem;
            font-weight: 700;
        }

        .dashboard-action-card {
            display: block;
            height: 100%;
            padding: 20px;
            border-radius: 16px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            color: #111827;
            text-decoration: none !important;
            box-shadow: 0 0.5rem 1rem rgba(15, 23, 42, 0.05);
        }

        .dashboard-action-card:hover {
            color: #111827;
            border-color: #cbd5e1;
        }

        .dashboard-action-title {
            display: block;
            font-size: 1.05rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .dashboard-action-text {
            display: block;
            color: #6b7280;
            line-height: 1.5;
        }

        .dashboard-list-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            background: #f8fafc;
            margin-bottom: 10px;
            gap: 8px;
        }

        .dashboard-mini-stat {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 10px 12px;
            text-align: left;
            height: 100%;
        }

        .dashboard-mini-stat small {
            display: block;
            color: #64748b;
            font-size: 0.78rem;
        }

        .dashboard-mini-stat strong {
            display: block;
            margin-top: 4px;
            font-size: 1.2rem;
            color: #0f172a;
            line-height: 1.1;
        }

        .dashboard-kpi-link {
            display: block;
            text-decoration: none !important;
            color: inherit;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .dashboard-kpi-link:hover,
        .dashboard-kpi-link:focus {
            color: inherit;
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(15, 23, 42, 0.14);
        }

        @media (max-width: 767.98px) {
            .dashboard-metric-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-shop-extra {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endsection
