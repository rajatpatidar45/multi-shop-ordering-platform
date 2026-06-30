@extends('admin.layout.app')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $emptyColumnCount = $showShopColumn ? 14 : 13;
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
        $selectedCategoryId = (int) ($selectedCategoryId ?? 0);
        $selectedSubCategoryId = (int) ($selectedSubCategoryId ?? 0);
        $selectedStatus = $selectedStatus ?? '';
        $dashboardFilter = $dashboardFilter ?? '';
        $search = $search ?? '';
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
                    @if($dashboardFilter === 'without_image')
                        <div class="alert alert-info">Showing products without image.</div>
                    @elseif($dashboardFilter === 'without_options')
                        <div class="alert alert-info">Showing products without option groups.</div>
                    @elseif($dashboardFilter === 'with_options')
                        <div class="alert alert-info">Showing products that have option groups.</div>
                    @endif
                    <div class="col-lg-12 col-md-12">
                        <div class="box-bg">
                            <form method="get" action="{{ $indexRoute }}" class="mb-3">
                                <div class="row align-items-end">
                                    @if($isSuperAdmin && ! $isContextShop)
                                        <div class="col-sm-12 col-md-4 col-lg-3">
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
                                    <div class="col-sm-12 col-md-4 col-lg-3">
                                        <div class="form-group mb-0">
                                            <label for="category_id" class="form-label">Filter By Category</label>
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
                                    <div class="col-sm-12 col-md-4 col-lg-3">
                                        <div class="form-group mb-0">
                                            <label for="subcategory_id" class="form-label d-inline-flex align-items-center">
                                                <span>Filter By Subcategory</span>
                                                <span class="product-info-tooltip ml-2" tabindex="0" aria-label="Select a subcategory to enable product reorder.">
                                                    <i class="fa fa-info-circle text-muted" aria-hidden="true"></i>
                                                    <span class="product-info-tooltip__content">Select a subcategory to enable product reorder.</span>
                                                </span>
                                            </label>
                                            <select class="form-control" id="subcategory_id" name="subcategory_id" onchange="this.form.submit()">
                                                <option value="">All subcategories</option>
                                                @foreach($subcategories as $subcategory)
                                                    <option value="{{ $subcategory->id }}" {{ $selectedSubCategoryId === (int) $subcategory->id ? 'selected' : '' }}>
                                                        {{ $subcategory->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-12 col-md-4 col-lg-2 mt-3 mt-md-0">
                                        <div class="form-group mb-0">
                                            <label for="status" class="form-label">Filter By Status</label>
                                            <select class="form-control" id="status" name="status" onchange="this.form.submit()">
                                                <option value="">All status</option>
                                                <option value="active" {{ $selectedStatus === 'active' ? 'selected' : '' }}>Active</option>
                                                <option value="inactive" {{ $selectedStatus === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-12 col-md-6 col-lg-1 mt-3 mt-lg-0">
                                        <div class="d-flex align-items-center g-20">
                                            <button type="submit" class="btn btn-primary">Apply</button>
                                            <a href="{{ $indexRoute }}" class="btn btn-secondary">Reset</a>

                                        </div>
                                    </div>
                                </div>
                            </form>

                            <div class="row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive">
                                        <table id="winnersTable" class="table table-striped table-bordered sortable-product">
                                            <thead>
                                                <tr>
                                                    <th style="width: 40px;"></th>
                                                    <th>#</th>
                                                    @if($showShopColumn)
                                                        <th>Shop</th>
                                                    @endif
                                                    <th>Name</th>
                                                    <th>Category</th>
                                                    <th>Subcategory</th>
                                                    <th>Price</th>
                                                    <th>Type</th>
                                                    <th>Stock</th>
                                                    <th class="pickup-window-cell">Pickup Window</th>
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
                                                        <td>
                                                            @can('view', $product)
                                                                <a href="{{ $currentShop ? route('admin.shop.product.show', [$shopRouteValue, $product]) : route('product.show', $product) }}"
                                                                    class="product-name-link">
                                                                    {{ $product->name }}
                                                                </a>
                                                            @else
                                                                {{ $product->name }}
                                                            @endcan
                                                        </td>
                                                        <td>{{ $product->subCategory?->category?->name ?: '' }}</td>
                                                        <td>{{ $product->subCategory?->name ?: '' }}</td>
                                                        <td class="text-nowrap">
                                                            {!! (float) $product->price > 0
                                                                ? '&euro;&nbsp;' . number_format((float) $product->price, 2, ',', '.')
                                                                : '' !!}
                                                        </td>
                                                        <td>
                                                            @if($product->normalizedProductType() === \App\Models\Product::TYPE_RENT)
                                                                <span class="badge bg-warning text-dark">Rent</span>
                                                            @else
                                                                <span class="badge bg-secondary">Sale</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($product->normalizedProductType() === \App\Models\Product::TYPE_RENT)
                                                                {{ $product->always_available ? 'Always available' : (int) ($product->stock_quantity ?? 0) }}
                                                            @else
                                                            @endif
                                                        </td>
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

    <div id="productImageLightbox" class="product-image-lightbox" aria-hidden="true">
        <button type="button" class="product-image-lightbox-close" id="productImageLightboxClose" aria-label="Close preview">
            &times;
        </button>
        <div class="product-image-lightbox-inner">
            <img src="" alt="Product preview" id="productImageLightboxImage" class="product-preview-modal-image">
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
            const selectedCategoryId = Number("{{ $selectedCategoryId }}");
            const selectedSubCategoryId = Number("{{ $selectedSubCategoryId }}");
            const hasSearch = "{{ $search !== '' ? 'true' : 'false' }}" === 'true';
            const sortOrderColumnIndex = 1;
            const canReorder =
                selectedSubCategoryId > 0 &&
                !hasSearch;
            const productImageLightbox = document.getElementById('productImageLightbox');
            const productImageLightboxImage = document.getElementById('productImageLightboxImage');
            const productImageLightboxClose = document.getElementById('productImageLightboxClose');

            function openImageLightbox(imageUrl) {
                if (!productImageLightbox || !productImageLightboxImage || !imageUrl) {
                    return;
                }

                productImageLightboxImage.src = imageUrl;
                productImageLightbox.classList.add('is-open');
                productImageLightbox.setAttribute('aria-hidden', 'false');
                document.body.classList.add('product-lightbox-open');
            }

            function closeImageLightbox() {
                if (!productImageLightbox || !productImageLightboxImage) {
                    return;
                }

                productImageLightbox.classList.remove('is-open');
                productImageLightbox.setAttribute('aria-hidden', 'true');
                productImageLightboxImage.src = '';
                document.body.classList.remove('product-lightbox-open');
            }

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
                                shop_id: shopId,
                                subcategory_id: selectedSubCategoryId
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

                openImageLightbox(imageUrl);
            });

            if (productImageLightboxClose) {
                productImageLightboxClose.addEventListener('click', closeImageLightbox);
            }

            if (productImageLightbox) {
                productImageLightbox.addEventListener('click', function(event) {
                    if (event.target === productImageLightbox) {
                        closeImageLightbox();
                    }
                });
            }

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeImageLightbox();
                }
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

        .product-name-link {
            color: #212529;
            font-weight: 600;
            text-decoration: none;
        }

        .product-name-link:hover,
        .product-name-link:focus {
            color: #495057;
            text-decoration: none;
        }

        .sortable-product th.pickup-window-cell,
        .sortable-product td.pickup-window-cell {
            white-space: nowrap;
            min-width: 210px;
        }

        .product-info-tooltip {
            position: relative;
            display: inline-flex;
            align-items: center;
            cursor: help;
        }

        .product-info-tooltip__content {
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

        .product-info-tooltip:hover .product-info-tooltip__content,
        .product-info-tooltip:focus .product-info-tooltip__content {
            opacity: 1;
            visibility: visible;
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

        .product-image-lightbox {
            position: fixed;
            inset: 0;
            background: rgba(17, 24, 39, 0.82);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 24px;
        }

        .product-image-lightbox.is-open {
            display: flex;
        }

        .product-image-lightbox-inner {
            max-width: min(92vw, 1080px);
            max-height: 88vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image-lightbox .product-preview-modal-image {
            max-width: 100%;
            max-height: 88vh;
            object-fit: contain;
            border-radius: 12px;
            box-shadow: 0 18px 44px rgba(0, 0, 0, 0.35);
            background: #fff;
        }

        .product-image-lightbox-close {
            position: absolute;
            top: 16px;
            right: 20px;
            border: 0;
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            width: 40px;
            height: 40px;
            border-radius: 999px;
            font-size: 30px;
            line-height: 1;
            cursor: pointer;
        }

        body.product-lightbox-open {
            overflow: hidden;
        }

    </style>
@endsection
