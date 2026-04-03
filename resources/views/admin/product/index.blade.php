@extends('admin.layout.app')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $emptyColumnCount = $showShopColumn ? 11 : 10;
        $placeholderImageUrl = "data:image/svg+xml;base64," . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="220" viewBox="0 0 320 220">'
            . '<rect width="320" height="220" fill="#f3f4f6"/>'
            . '<path d="M105 145l32-38 24 28 22-18 32 28H105z" fill="#cbd5e1"/>'
            . '<circle cx="132" cy="86" r="14" fill="#d1d5db"/>'
            . '<text x="160" y="185" text-anchor="middle" font-family="Arial, sans-serif" font-size="18" fill="#6b7280">No Image</text>'
            . '</svg>'
        );
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $indexRoute = $currentShop ? route('admin.shop.product.index', $shopRouteValue) : route('product.index');
        $createRoute = $currentShop ? route('admin.shop.product.create', $shopRouteValue) : route('product.create');
        $reorderRoute = $currentShop ? route('admin.shop.product.reorder', $shopRouteValue) : route('product.reorder');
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
                                                    <th>#</th>
                                                    @if($showShopColumn)
                                                        <th>Shop</th>
                                                    @endif
                                                    <th>Subcategory</th>
                                                    <th>Name</th>
                                                    <th>Price</th>
                                                    <th>Pickup Window</th>
                                                    <th>Image</th>
                                                    <th>Active / Inactive</th>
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
                                                        <td class="text-center align-middle product-drag-cell">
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
                                                            @php
                                                                $imageUrl = $product->image ? asset('storage/' . ltrim($product->image, '/')) : $placeholderImageUrl;
                                                            @endphp
                                                            <img src="{{ $imageUrl }}"
                                                                alt="{{ $product->name }}"
                                                                width="84"
                                                                height="84"
                                                                style="width:84px;height:84px;object-fit:cover;border-radius:12px;border:1px solid #dee2e6;"
                                                                class="product-index-image product-index-image--loading {{ $product->image ? 'product-image-preview-trigger' : 'product-index-image--placeholder' }}"
                                                                data-full-image="{{ $product->image ? $imageUrl : '' }}"
                                                                onload="this.classList.remove('product-index-image--loading')"
                                                                onerror="this.onerror=null;this.src='{{ $placeholderImageUrl }}';this.dataset.fullImage='';this.classList.remove('product-image-preview-trigger');this.classList.add('product-index-image--placeholder');this.classList.remove('product-index-image--loading');">
                                                        </td>
                                                        <td>
                                                            @can('update', $product)
                                                                <div class="d-inline-flex align-items-center status-switch-wrapper">
                                                                    <div class="custom-control custom-switch mb-0">
                                                                        <input type="checkbox"
                                                                            class="custom-control-input js-status-toggle"
                                                                            id="productStatus{{ $product->id }}"
                                                                            data-route="{{ $currentShop ? route('admin.shop.product.toggle-status', [$shopRouteValue, $product]) : route('product.toggle-status', $product) }}"
                                                                            {{ $product->is_active ? 'checked' : '' }}>
                                                                        <label class="custom-control-label" for="productStatus{{ $product->id }}"></label>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                -
                                                            @endcan
                                                        </td>
                                                        <td>
                                                            <span class="badge {{ $product->is_active ? 'bg-success' : 'bg-danger' }} status-toggle-text">
                                                                {{ $product->is_active ? 'Active' : 'Inactive' }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex">
                                                                @can('view', $product)
                                                                    <a href="{{ $currentShop ? route('admin.shop.product.show', [$shopRouteValue, $product]) : route('product.show', $product) }}"
                                                                        class="btn btn-outline-secondary mx-2">
                                                                        <i class="fa fa-eye"></i>
                                                                    </a>
                                                                @endcan

                                                                @can('update', $product)
                                                                    <a href="{{ $currentShop ? route('admin.shop.product.edit', [$shopRouteValue, $product]) : route('product.edit', $product) }}"
                                                                        class="btn btn-outline-primary mx-2">
                                                                        <i class="fa fa-pencil"></i>
                                                                    </a>
                                                                @endcan

                                                                @can('delete', $product)
                                                                    <form action="{{ $currentShop ? route('admin.shop.product.destroy', [$shopRouteValue, $product]) : route('product.destroy', $product) }}"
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

    <div class="modal fade" id="productImagePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0">
                <div class="modal-header">
                    <h5 class="modal-title">Product Image</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center p-3">
                    <img src="" alt="Product preview" id="productImagePreviewModalImage" class="img-fluid product-preview-modal-image">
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

            $(document).on('click', '.product-image-preview-trigger', function() {
                const imageUrl = $(this).data('full-image');

                if (!imageUrl) {
                    return;
                }

                $('#productImagePreviewModalImage').attr('src', imageUrl);
                $('#productImagePreviewModal').modal('show');
            });

            $('#productImagePreviewModal').on('hidden.bs.modal', function() {
                $('#productImagePreviewModalImage').attr('src', '');
            });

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
                            title: 'Unable to update product status'
                        });
                    }
                });
            });
        });
    </script>
    <style>
        .sortable-product td,
        .sortable-product th {
            vertical-align: middle;
        }

        .product-drag-cell {
            width: 48px;
            min-width: 48px;
            padding-left: 0.5rem !important;
            padding-right: 0.5rem !important;
        }

        .drag-handle {
            cursor: grab;
            color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 84px;
            font-size: 1.05rem;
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

        .product-index-image {
            width: 84px;
            height: 84px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid #dee2e6;
            display: block;
            background: #f3f4f6;
        }

        .product-index-image--loading {
            visibility: hidden;
        }

        .product-image-preview-trigger {
            cursor: zoom-in;
        }

        .product-index-image--placeholder {
            opacity: 0.92;
        }

        .product-preview-modal-image {
            max-height: 70vh;
            border-radius: 14px;
        }

    </style>
@endsection
