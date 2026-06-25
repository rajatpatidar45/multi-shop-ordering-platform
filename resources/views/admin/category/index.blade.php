@extends('admin.layout.app')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $emptyColumnCount = $showShopColumn ? 8 : 7;
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $indexRoute = $currentShop
            ? route('admin.shop.category.index', $shopRouteValue)
            : route('category.index');
        $subIndexRouteParams = [];
        if (! $currentShop && (int) ($selectedShopId ?? 0) > 0) {
            $subIndexRouteParams['shop_id'] = (int) $selectedShopId;
        }
        $subIndexRoute = $currentShop
            ? route('admin.shop.subcategory.index', $shopRouteValue)
            : route('subcategory.index', $subIndexRouteParams);
        $createRoute = $currentShop
            ? route('admin.shop.category.create', $shopRouteValue)
            : route('category.create');
        $reorderRoute = $currentShop
            ? route('admin.shop.category.reorder', $shopRouteValue)
            : route('category.reorder');
    @endphp
    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Main Category</h3>
                    @can('create', \App\Models\Category::class)
                        <div class="card-tools">
                            <a href="{{ $createRoute }}" class="btn btn-primary">Add</a>
                        </div>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="col-lg-12 col-md-12">
                        <div class="box-bg">
                            <div class="settings-tabs mb-3" role="tablist" aria-label="Category tabs">
                                <a class="settings-tab-btn active is-active" href="{{ $indexRoute }}" aria-current="page">Main</a>
                                <a class="settings-tab-btn" href="{{ $subIndexRoute }}">Sub</a>
                            </div>
                            @if($isSuperAdmin && ! $isContextShop)
                                <form method="get" action="{{ $indexRoute }}" class="mb-3">
                                    <div class="row align-items-end">
                                        <div class="col-sm-12 col-md-5 col-lg-4">
                                            <div class="form-group mb-0">
                                                <label for="shop_id" class="form-label">Filter By Shop</label>
                                                <select class="form-control" id="shop_id" name="shop_id" onchange="this.form.submit()">
                                                    <option value="">All shops</option>
                                                    @foreach($shops as $shop)
                                                        <option value="{{ $shop->id }}" {{ (int) $selectedShopId === (int) $shop->id ? 'selected' : '' }}>
                                                            {{ $shop->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        @if(!$selectedShopId)
                                            <div class="col-sm-12 col-md-7 col-lg-8 mt-2 mt-md-0">
                                                <div class="alert alert-info mb-0 py-2">
                                                    Select a shop to enable category drag and drop reorder.
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </form>
                            @endif
                            <div class="row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive">
                                        <table id="winnersTable" class="table table-striped table-bordered sortable-category">
                                            <thead>
                                                <tr>
                                                    <th style="width: 40px;"></th>
                                                    <th>#</th>
                                                    @if($showShopColumn)
                                                        <th>Shop</th>
                                                    @endif
                                                    <th>Icon</th>
                                                    <th>Name</th>
                                                    <th>Active / Inactive</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($categories as $category)
                                                    <tr data-id="{{ $category->id }}" data-shop-id="{{ $category->shop_id }}">
                                                        <td class="text-center align-middle">
                                                            <span class="drag-handle" title="Drag to reorder">
                                                                <i class="fa fa-bars"></i>
                                                            </span>
                                                        </td>
                                                        <td>{{ $category->sort_order }}</td>
                                                        @if($showShopColumn)
                                                            <td>{{ $category->shop?->name ?: '' }}</td>
                                                        @endif
                                                        <td class="text-center align-middle">
                                                            @if($category->icon)
                                                                <img src="{{ asset('storage/' . $category->icon) }}" alt="{{ $category->name }} icon" width="40" height="40" style="object-fit: contain;">
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>{{ $category->name }}</td>
                                                        <td>
                                                            @can('update', $category)
                                                                <div class="d-inline-flex align-items-center status-switch-wrapper">
                                                                    <div class="custom-control custom-switch mb-0">
                                                                        <input type="checkbox"
                                                                            class="custom-control-input js-status-toggle"
                                                                            id="categoryStatus{{ $category->id }}"
                                                                            data-route="{{ $currentShop ? route('admin.shop.category.toggle-status', [$shopRouteValue, $category]) : route('category.toggle-status', $category) }}"
                                                                            {{ $category->is_active ? 'checked' : '' }}>
                                                                        <label class="custom-control-label" for="categoryStatus{{ $category->id }}"></label>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                -
                                                            @endcan
                                                        </td>
                                                        <td>
                                                            <span class="badge {{ $category->is_active ? 'bg-success' : 'bg-danger' }} status-toggle-text">
                                                                {{ $category->is_active ? 'Active' : 'Inactive' }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex">
                                                                @can('update', $category)
                                                                    <a href="{{ $currentShop ? route('admin.shop.category.edit', [$shopRouteValue, $category]) : route('category.edit', $category) }}" class="btn btn-outline-primary mx-2">
                                                                        <i class="fa fa-pencil"></i>
                                                                    </a>
                                                                @endcan

                                                                @can('delete', $category)
                                                                    <form action="{{ $currentShop ? route('admin.shop.category.destroy', [$shopRouteValue, $category]) : route('category.destroy', $category) }}" method="post">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="button" class="btn btn-danger btn-sm ml-2 delete-category">
                                                                            <i class="fa fa-trash"></i>
                                                                        </button>
                                                                    </form>
                                                                @endcan
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="{{ $emptyColumnCount }}" class="text-center">No Data Found</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('page-styles')
    <style>
        .settings-tabs {
            display: inline-flex;
            border-bottom: 0;
            gap: 6px;
            flex-wrap: wrap;
        }

        .settings-tab-btn {
            border: 1px solid #d1d5db !important;
            border-radius: 8px;
            background: #e5e7eb;
            color: #475569;
            font-weight: 600;
            font-size: 0.9rem;
            padding: 8px 14px;
            line-height: 1;
            transition: all 0.2s ease;
            cursor: pointer;
            margin-bottom: 0 !important;
            text-decoration: none !important;
        }

        .settings-tab-btn:hover {
            background: #dbe1e8;
            color: #1f2937;
            text-decoration: none !important;
        }

        .settings-tab-btn.is-active,
        .settings-tab-btn.active {
            background: #ffffff !important;
            color: #0f172a !important;
            border-color: #cbd5e1 !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.16);
        }

        .drag-handle {
            cursor: grab;
            color: #6c757d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
        }

        .sortable-category tbody tr:not(.ui-sortable-helper) .drag-handle {
            opacity: 1;
        }

        .sorting-row {
            background: #f8f9fa;
        }

        .sortable-placeholder {
            height: 56px;
            background: rgba(0, 123, 255, 0.08);
            border: 1px dashed #0d6efd;
            visibility: visible !important;
        }

    </style>
@endpush

@section('scripts')
    <script src="{{ asset('assets/admin/js/action.js') }}"></script>
    <script>
        $(document).ready(function() {
            deleteActionHandler('.delete-category', {
                confirmTitle: 'Delete Category',
                confirmText: 'Are you sure you want to delete this category?',
                adminuserText: 'You are not allowed to delete this category.',
                confirmButtonText: 'Yes, delete category!'
            });

            const isSuperAdmin = {{ $isSuperAdmin ? 'true' : 'false' }};
            const selectedShopId = Number("{{ (int) ($selectedShopId ?? 0) }}");
            const sortOrderColumnIndex = 1;
            const canReorder = !isSuperAdmin || selectedShopId > 0;

            function fixHelperWidths(e, tr) {
                const $originals = tr.children();
                const $helper = tr.clone();
                $helper.children().each(function(index) {
                    $(this).width($originals.eq(index).outerWidth());
                });
                return $helper;
            }

            if (canReorder) {
                $('.sortable-category tbody').sortable({
                    axis: 'y',
                    handle: '.drag-handle',
                    helper: fixHelperWidths,
                    placeholder: 'sortable-placeholder',
                    cursor: 'grabbing',
                    tolerance: 'pointer',
                    start: function(event, ui) {
                        ui.placeholder.height(ui.item.outerHeight());
                        ui.item.addClass('sorting-row');
                    },
                    stop: function(event, ui) {
                        ui.item.removeClass('sorting-row');
                    },
                    update: function () {
                        const categoryIds = [];
                        let shopId = selectedShopId || null;

                        $('.sortable-category tbody tr').each(function () {
                            categoryIds.push($(this).data('id'));
                            if (!shopId) {
                                shopId = $(this).data('shop-id');
                            }
                        });

                        $.ajax({
                            url: "{{ $reorderRoute }}",
                            type: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                category_ids: categoryIds,
                                shop_id: shopId
                            },
                            success: function() {
                                Toast.fire({
                                    icon: 'success',
                                    title: 'Category order updated'
                                });
                                $('.sortable-category tbody tr').each(function(index) {
                                    $(this).find('td').eq(sortOrderColumnIndex).text(index + 1);
                                });
                            },
                            error: function() {
                                Toast.fire({
                                    icon: 'error',
                                    title: 'Unable to update category order'
                                });
                                location.reload();
                            }
                        });
                    }
                });

                $('.sortable-category tbody').disableSelection();
            }

            $(document).on('change', '.js-status-toggle', function() {
                const checkbox = this;
                const isActive = checkbox.checked;

                $.ajax({
                    url: checkbox.dataset.route,
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        const badge = $(checkbox).closest('tr').find('.status-toggle-text');
                        badge.text(response.label);
                        badge.toggleClass('bg-success', response.is_active);
                        badge.toggleClass('bg-danger', !response.is_active);
                        Toast.fire({
                            icon: 'success',
                            title: response.message
                        });
                    },
                    error: function() {
                        checkbox.checked = !isActive;
                        Toast.fire({
                            icon: 'error',
                            title: 'Unable to update category status'
                        });
                    }
                });
            });
        });
    </script>
@endsection
