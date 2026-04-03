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
        $createRoute = $currentShop
            ? route('admin.shop.subcategory.create', $shopRouteValue)
            : route('subcategory.create');
        $reorderRoute = $currentShop
            ? route('admin.shop.subcategory.reorder', $shopRouteValue)
            : route('subcategory.reorder');
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Subcategory</h3>
                    @can('create', \App\Models\SubCategory::class)
                        <div class="card-tools">
                            <a href="{{ $createRoute }}" class="btn btn-primary">Add</a>
                        </div>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="col-lg-12 col-md-12">
                        <div class="box-bg">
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
                                    </div>
                                </form>
                            @endif

                            <div class="row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive">
                                        <table id="subcategoryTable" class="table table-striped table-bordered sortable-subcategory">
                                            <thead>
                                                <tr>
                                                    <th style="width: 40px;"></th>
                                                    <th>#</th>
                                                    @if($showShopColumn)
                                                        <th>Shop</th>
                                                    @endif
                                                    <th>Category</th>
                                                    <th>Name</th>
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
                                                        <td>{{ $subcategory->sort_order }}</td>
                                                        @if($showShopColumn)
                                                            <td>{{ $subcategory->shop?->name ?: '-' }}</td>
                                                        @endif
                                                        <td>{{ $subcategory->category?->name ?: '-' }}</td>
                                                        <td>{{ $subcategory->name }}</td>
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
                                shop_id: shopId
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
    <style>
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
@endsection
