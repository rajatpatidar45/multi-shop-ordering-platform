@extends('admin.layout.app')
@section('content')
    @php
        $selectedShopRouteValue = $selectedShop ? \App\AdminShopRouteId::encode($selectedShop, auth()->user()) : null;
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

                        <div class="row">
                            @forelse($shops as $shop)
                                @php
                                    $shopRouteValue = \App\AdminShopRouteId::encode($shop, auth()->user());
                                @endphp
                                <div class="col-sm-12 col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm dashboard-shop-card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h4 class="mb-1">{{ $shop->name }}</h4>
                                                    <p class="text-muted mb-0">
                                                        {{ $shop->assigned_shop_admin_email ?: 'No shop admin assigned' }}
                                                    </p>
                                                </div>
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
                                @if($isSuperAdmin)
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
                            <div class="row mb-4">
                                <div class="col-sm-12 col-md-4 mb-3">
                                    <div class="dashboard-stat-card">
                                        <span class="dashboard-stat-label">Categories</span>
                                        <span class="dashboard-stat-value">{{ $selectedShop->categories_count }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-12 col-md-4 mb-3">
                                    <div class="dashboard-stat-card">
                                        <span class="dashboard-stat-label">Products</span>
                                        <span class="dashboard-stat-value">{{ $selectedShop->products_count }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-12 col-md-4 mb-3">
                                    <div class="dashboard-stat-card">
                                        <span class="dashboard-stat-label">Orders</span>
                                        <span class="dashboard-stat-value">{{ $selectedShop->orders_count }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-sm-12 col-md-6 col-lg-4 mb-3">
                                    <a href="{{ route('admin.shop.category.index', $selectedShopRouteValue) }}" class="dashboard-action-card">
                                        <span class="dashboard-action-title">Manage Categories</span>
                                        <span class="dashboard-action-text">Open category list and reorder items for this shop.</span>
                                    </a>
                                </div>
                                <div class="col-sm-12 col-md-6 col-lg-4 mb-3">
                                    <a href="{{ route('admin.shop.subcategory.index', $selectedShopRouteValue) }}" class="dashboard-action-card">
                                        <span class="dashboard-action-title">Manage Subcategories</span>
                                        <span class="dashboard-action-text">Open subcategory list for this shop.</span>
                                    </a>
                                </div>
                                <div class="col-sm-12 col-md-6 col-lg-4 mb-3">
                                    <a href="{{ route('admin.shop.product.index', $selectedShopRouteValue) }}" class="dashboard-action-card">
                                        <span class="dashboard-action-title">Manage Products</span>
                                        <span class="dashboard-action-text">Open product list for this shop.</span>
                                    </a>
                                </div>
                                @if($isSuperAdmin)
                                    <div class="col-sm-12 col-md-6 col-lg-4 mb-3">
                                        <a href="{{ route('shop.index') }}" class="dashboard-action-card">
                                            <span class="dashboard-action-title">Shops</span>
                                            <span class="dashboard-action-text">Go back to the full shop management list.</span>
                                        </a>
                                    </div>
                                @endif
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

        @media (max-width: 767.98px) {
            .dashboard-metric-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endsection
