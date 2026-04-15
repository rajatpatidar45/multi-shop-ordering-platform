@extends('admin.layout.app')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $emptyColumnCount = $showShopColumn ? 8 : 7;
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $indexRoute = $currentShop
            ? route('admin.shop.subcategory.index', $shopRouteValue)
            : route('subcategory.index');
        $mainIndexRouteParams = [];
        if (! $currentShop && (int) ($selectedShopId ?? 0) > 0) {
            $mainIndexRouteParams['shop_id'] = (int) $selectedShopId;
        }
        $mainIndexRoute = $currentShop
            ? route('admin.shop.category.index', $shopRouteValue)
            : route('category.index', $mainIndexRouteParams);
        $createRoute = $currentShop
            ? route('admin.shop.subcategory.create', $shopRouteValue)
            : route('subcategory.create');
        $reorderRoute = $currentShop
            ? route('admin.shop.subcategory.reorder', $shopRouteValue)
            : route('subcategory.reorder');
        $selectedCategoryId = (int) ($selectedCategoryId ?? 0);
        $search = $search ?? '';
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Sub Category</h3>
                    @can('create', \App\Models\SubCategory::class)
                        <div class="card-tools">
                            <a href="{{ $createRoute }}" class="btn btn-primary">Add</a>
                        </div>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="col-lg-12 col-md-12">
                        <div class="box-bg">
                            <div class="settings-tabs mb-3" role="tablist" aria-label="Category tabs">
                                <a class="settings-tab-btn" href="{{ $mainIndexRoute }}">Main</a>
                                <a class="settings-tab-btn active is-active" href="{{ $indexRoute }}" aria-current="page">Sub</a>
                            </div>
                            <form method="get" action="{{ $indexRoute }}" class="mb-3">
                                <div class="row align-items-end">
                                    @if($isSuperAdmin && ! $isContextShop)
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
                                    @endif
                                    <div class="col-sm-12 col-md-5 col-lg-4">
                                        <div class="form-group mb-0">
                                            <label for="category_id" class="form-label d-inline-flex align-items-center">
                                                <span>Filter By Category</span>
                                                <span class="subcategory-info-tooltip ml-2" tabindex="0" aria-label="Select a category to enable subcategory reorder.">
                                                    <i class="fa fa-info-circle text-muted" aria-hidden="true"></i>
                                                    <span class="subcategory-info-tooltip__content">Select a category to enable subcategory reorder.</span>
                                                </span>
                                            </label>
                                            <select class="form-control" id="category_id" name="category_id" onchange="this.form.submit()">
                                                <option value="">All categories</option>
                                                @foreach($categories as $category)
                                                    <option value="{{ $category->id }}" {{ $selectedCategoryId === (int) $category->id ? 'selected' : '' }}>
                                                        {{ $category->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-12 col-md-4 col-lg-3 mt-3 mt-md-0">
                                        <a href="{{ $indexRoute }}" class="btn btn-secondary">Reset</a>
                                    </div>
                                </div>
                            </form>

                            <div class="row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive">
                                        <table id="winnersTable" class="table table-striped table-bordered sortable-subcategory">
                                            <thead>
                                                <tr>
                                                    <th style="width: 40px;"></th>
                                                    @if($showShopColumn)
                                                        <th>Shop</th>
                                                    @endif
                                                    <th>#</th>
                                                    <th>Name</th>
                                                    <th>Category</th>
                                                    <th>Reorder</th>
                                                    <th>Active / Inactive</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($subcategories as $subcategory)
                                                    <tr data-id="{{ $subcategory->id }}" data-shop-id="{{ $subcategory->shop_id }}">
                                                        <td class="text-center align-middle">
                                                            <span class="drag-handle" title="Drag to reorder">
                                                                <i class="fa fa-bars"></i>
                                                            </span>
                                                        </td>
                                                        <td>{{ $loop->iteration }}</td>
                                                        @if($showShopColumn)
                                                            <td>{{ $subcategory->shop?->name ?: '-' }}</td>
                                                        @endif
                                                        <td>{{ $subcategory->name }}</td>
                                                        <td>{{ $subcategory->category?->name ?: '-' }}</td>
                                                        <td>{{ $subcategory->sort_order }}</td>
                                                        <td>
                                                            @can('update', $subcategory)
                                                                <div class="d-inline-flex align-items-center status-switch-wrapper">
                                                                    <div class="custom-control custom-switch mb-0">
                                                                        <input type="checkbox"
                                                                            class="custom-control-input js-status-toggle"
                                                                            id="subcategoryStatus{{ $subcategory->id }}"
                                                                            data-route="{{ $currentShop ? route('admin.shop.subcategory.toggle-status', [$shopRouteValue, $subcategory]) : route('subcategory.toggle-status', $subcategory) }}"
                                                                            {{ $subcategory->is_active ? 'checked' : '' }}>
                                                                        <label class="custom-control-label" for="subcategoryStatus{{ $subcategory->id }}"></label>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                -
                                                            @endcan
                                                        </td>
                                                        <td>
                                                            <span class="badge {{ $subcategory->is_active ? 'bg-success' : 'bg-danger' }} status-toggle-text">
                                                                {{ $subcategory->is_active ? 'Active' : 'Inactive' }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex">
                                                                @can('update', $subcategory)
                                                                    <a href="{{ $currentShop ? route('admin.shop.subcategory.edit', [$shopRouteValue, $subcategory]) : route('subcategory.edit', $subcategory) }}"
                                                                        class="btn btn-outline-primary mx-2">
                                                                        <i class="fa fa-pencil"></i>
                                                                    </a>
                                                                @endcan

                                                                @can('delete', $subcategory)
                                                                    <form action="{{ $currentShop ? route('admin.shop.subcategory.destroy', [$shopRouteValue, $subcategory]) : route('subcategory.destroy', $subcategory) }}"
                                                                        method="post">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="button" class="btn btn-danger btn-sm ml-2 delete-subcategory">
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

        .subcategory-info-tooltip {
            position: relative;
            display: inline-flex;
            align-items: center;
            cursor: help;
        }

        .subcategory-info-tooltip__content {
            position: absolute;
            left: calc(100% + 8px);
            top: 50%;
            transform: translateY(-50%);
            min-width: 240px;
            max-width: 280px;
            padding: 8px 10px;
            border-radius: 6px;
            background: #fff;
            color: #111827;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.4;
            white-space: normal;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            z-index: 20;
            border: 1px solid #d1d5db;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12);
            transition: opacity 0.15s ease;
        }

        .subcategory-info-tooltip:hover .subcategory-info-tooltip__content,
        .subcategory-info-tooltip:focus .subcategory-info-tooltip__content {
            opacity: 1;
            visibility: visible;
        }

        .drag-handle {
            cursor: grab;
            color: #6c757d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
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
            deleteActionHandler('.delete-subcategory', {
                confirmTitle: 'Delete Subcategory',
                confirmText: 'Are you sure you want to delete this subcategory?',
                adminuserText: 'You are not allowed to delete this subcategory.',
                confirmButtonText: 'Yes, delete subcategory!'
            });

            const isSuperAdmin = {{ $isSuperAdmin ? 'true' : 'false' }};
            const selectedShopId = Number("{{ (int) ($selectedShopId ?? 0) }}");
            const selectedCategoryId = Number("{{ $selectedCategoryId }}");
            const hasSearch = "{{ $search !== '' ? 'true' : 'false' }}" === 'true';
            const sortOrderColumnIndex = 1;
            const canReorder =
                selectedCategoryId > 0 &&
                !hasSearch;

            function fixHelperWidths(e, tr) {
                const $originals = tr.children();
                const $helper = tr.clone();
                $helper.children().each(function(index) {
                    $(this).width($originals.eq(index).outerWidth());
                });
                return $helper;
            }

            if (canReorder) {
                $('.sortable-subcategory tbody').sortable({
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
                        const subCategoryIds = [];
                        let shopId = selectedShopId || null;

                        $('.sortable-subcategory tbody tr').each(function () {
                            subCategoryIds.push($(this).data('id'));
                            if (!shopId) {
                                shopId = $(this).data('shop-id');
                            }
                        });

                        $.ajax({
                            url: "{{ $reorderRoute }}",
                            type: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                subcategory_ids: subCategoryIds,
                                shop_id: shopId,
                                category_id: selectedCategoryId
                            },
                            success: function() {
                                Toast.fire({
                                    icon: 'success',
                                    title: 'Subcategory order updated'
                                });
                                $('.sortable-subcategory tbody tr').each(function(index) {
                                    $(this).find('td').eq(sortOrderColumnIndex).text(index + 1);
                                });
                            },
                            error: function() {
                                Toast.fire({
                                    icon: 'error',
                                    title: 'Unable to update subcategory order'
                                });
                                location.reload();
                            }
                        });
                    }
                });

                $('.sortable-subcategory tbody').disableSelection();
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
                            title: 'Unable to update subcategory status'
                        });
                    }
                });
            });
        });
    </script>
@endsection
