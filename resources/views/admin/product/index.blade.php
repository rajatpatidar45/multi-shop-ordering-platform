@extends('admin.layout.app')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $emptyColumnCount = $showShopColumn ? 9 : 8;
        $indexRoute = $currentShop ? route('admin.shop.product.index', $currentShop) : route('product.index');
        $createRoute = $currentShop ? route('admin.shop.product.create', $currentShop) : route('product.create');
        $reorderRoute = $currentShop ? route('admin.shop.product.reorder', $currentShop) : route('product.reorder');
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Product</h3>
                    <div class="card-tools">
                        <a href="{{ $createRoute }}" class="btn btn-primary">Add</a>
                    </div>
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
                                        @if(!$selectedShopId)
                                            <div class="col-sm-12 col-md-7 col-lg-8 mt-2 mt-md-0">
                                                <div class="alert alert-info mb-0 py-2">
                                                    Select a shop to enable product drag and drop reorder.
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </form>
                            @endif

                            <div class="row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive">
                                        <table id="productTable" class="table table-striped table-bordered sortable-product">
                                            <thead>
                                                <tr>
                                                    <th style="width: 40px;"></th>
                                                    <th>Sort Order</th>
                                                    @if($showShopColumn)
                                                        <th>Shop</th>
                                                    @endif
                                                    <th>Subcategory</th>
                                                    <th>Name</th>
                                                    <th>Price</th>
                                                    <th>Pickup Window</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($products as $product)
                                                    @php
                                                        $pickupWindow = collect([
                                                            $product->pickup_start_date ? \Illuminate\Support\Carbon::parse($product->pickup_start_date)->format('d M Y') : null,
                                                            $product->pickup_end_date ? \Illuminate\Support\Carbon::parse($product->pickup_end_date)->format('d M Y') : null,
                                                        ])->filter()->implode(' - ');
                                                    @endphp
                                                    <tr data-id="{{ $product->id }}" data-shop-id="{{ $product->shop_id }}">
                                                        <td class="text-center align-middle">
                                                            <span class="drag-handle" title="Drag to reorder">
                                                                <i class="fa fa-bars"></i>
                                                            </span>
                                                        </td>
                                                        <td>{{ $product->sort_order }}</td>
                                                        @if($showShopColumn)
                                                            <td>{{ $product->shop?->name ?: '' }}</td>
                                                        @endif
                                                        <td>{{ $product->subCategory?->name ?: '' }}</td>
                                                        <td>{{ $product->name }}</td>
                                                        <td>{{ number_format((float) $product->price, 2) }}</td>
                                                        <td>{{ $pickupWindow }}</td>
                                                        <td>
                                                            <span class="{{ $product->is_active ? 'badge bg-success' : 'badge bg-danger' }}">
                                                                {{ $product->is_active ? 'Active' : 'Inactive' }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex">
                                                                @can('update', $product)
                                                                    <a href="{{ $currentShop ? route('admin.shop.product.edit', [$currentShop, $product]) : route('product.edit', $product) }}"
                                                                        class="btn btn-outline-primary mx-2">
                                                                        <i class="fa fa-pencil"></i>
                                                                    </a>
                                                                @endcan

                                                                @can('delete', $product)
                                                                    <form action="{{ $currentShop ? route('admin.shop.product.destroy', [$currentShop, $product]) : route('product.destroy', $product) }}"
                                                                        method="post">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="button" class="btn btn-danger btn-sm ml-2 delete-product">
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
            deleteActionHandler('.delete-product', {
                confirmTitle: 'Delete Product',
                confirmText: 'Are you sure you want to delete this product?',
                adminuserText: 'You are not allowed to delete this product.',
                confirmButtonText: 'Yes, delete product!'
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
                $('.sortable-product tbody').sortable({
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
                        const productIds = [];
                        let shopId = selectedShopId || null;

                        $('.sortable-product tbody tr').each(function () {
                            productIds.push($(this).data('id'));
                            if (!shopId) {
                                shopId = $(this).data('shop-id');
                            }
                        });

                        $.ajax({
                            url: "{{ $reorderRoute }}",
                            type: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                product_ids: productIds,
                                shop_id: shopId
                            },
                            success: function() {
                                Toast.fire({
                                    icon: 'success',
                                    title: 'Product order updated'
                                });
                                $('.sortable-product tbody tr').each(function(index) {
                                    $(this).find('td').eq(sortOrderColumnIndex).text(index + 1);
                                });
                            },
                            error: function() {
                                Toast.fire({
                                    icon: 'error',
                                    title: 'Unable to update product order'
                                });
                                location.reload();
                            }
                        });
                    }
                });

                $('.sortable-product tbody').disableSelection();
            }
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
