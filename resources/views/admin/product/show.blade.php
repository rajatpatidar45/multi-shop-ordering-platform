@extends('admin.layout.app')

@section('content')
    @php
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $backRoute = $currentShop ? route('admin.shop.product.index', $shopRouteValue) : route('product.index');
        $editRoute = $currentShop ? route('admin.shop.product.edit', [$shopRouteValue, $product]) : route('product.edit', $product);
        $placeholderImageUrl = "data:image/svg+xml;base64," . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="220" viewBox="0 0 320 220">'
            . '<rect width="320" height="220" fill="#f3f4f6"/>'
            . '<path d="M105 145l32-38 24 28 22-18 32 28H105z" fill="#cbd5e1"/>'
            . '<circle cx="132" cy="86" r="14" fill="#d1d5db"/>'
            . '<text x="160" y="185" text-anchor="middle" font-family="Arial, sans-serif" font-size="18" fill="#6b7280">No Image</text>'
            . '</svg>'
        );
        $imageUrl = $product->image ? asset('storage/' . ltrim($product->image, '/')) : $placeholderImageUrl;
    @endphp

    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid px-0">
                <div class="card">
                    <div class="card-header d-flex position-relative align-items-center">
                        <h5 class="card-title mb-0">Product Details</h5>
                        <div class="position-absolute" style="right: 30px;">
                            <a href="{{ $backRoute }}" class="btn btn-secondary mr-2">Back</a>
                            @can('update', $product)
                                <a href="{{ $editRoute }}" class="btn btn-outline-primary">Edit</a>
                            @endcan
                        </div>
                    </div>
                    <div class="card-body pt-4">
                        <div class="row">
                            <div class="col-sm-12 col-lg-4 mb-4">
                                <img src="{{ $imageUrl }}"
                                    alt="{{ $product->name }}"
                                    class="img-fluid product-detail-image {{ $product->image ? 'product-image-preview-trigger' : 'product-detail-image--placeholder' }}"
                                    data-full-image="{{ $product->image ? $imageUrl : '' }}"
                                    onerror="this.onerror=null;this.src='{{ $placeholderImageUrl }}';this.dataset.fullImage='';this.classList.remove('product-image-preview-trigger');this.classList.add('product-detail-image--placeholder');">
                            </div>
                            <div class="col-sm-12 col-lg-8">
                                <div class="row">
                                    @if(auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN && ! $isContextShop)
                                        <div class="col-md-6 mb-3">
                                            <div class="product-detail-box">
                                                <div class="product-detail-label">Shop</div>
                                                <div class="product-detail-value">{{ $product->shop?->name ?: '' }}</div>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Subcategory</div>
                                            <div class="product-detail-value">{{ $product->subCategory?->name ?: '' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Category</div>
                                            <div class="product-detail-value">{{ $product->subCategory?->category?->name ?: '' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Name</div>
                                            <div class="product-detail-value">{{ $product->name }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Price</div>
                                            <div class="product-detail-value text-nowrap">&euro;&nbsp;{{ number_format((float) $product->price, 2, ',', '.') }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Product Type</div>
                                            <div class="product-detail-value">
                                                {{ $product->normalizedProductType() === \App\Models\Product::TYPE_RENT ? 'Rent' : 'Sale' }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Always Available</div>
                                            <div class="product-detail-value">
                                                {{ $product->normalizedProductType() === \App\Models\Product::TYPE_RENT ? ($product->always_available ? 'Yes' : 'No') : '-' }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Stock Quantity</div>
                                            <div class="product-detail-value">
                                                {{ $product->normalizedProductType() === \App\Models\Product::TYPE_RENT ? ($product->always_available ? 'Always available' : (int) ($product->stock_quantity ?? 0)) : '-' }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Status</div>
                                            <div class="product-detail-value">{{ $product->is_active ? 'Active' : 'Inactive' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Pickup Start Date</div>
                                            <div class="product-detail-value">{{ $product->pickup_start_date ? \Illuminate\Support\Carbon::parse($product->pickup_start_date)->format('d M Y') : '' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Pickup End Date</div>
                                            <div class="product-detail-value">{{ $product->pickup_end_date ? \Illuminate\Support\Carbon::parse($product->pickup_end_date)->format('d M Y') : '' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Short Description</div>
                                            <div class="product-detail-value">{{ $product->short_description }}</div>
                                        </div>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <div class="product-detail-box">
                                            <div class="product-detail-label">Content</div>
                                            <div class="product-detail-richtext">{!! $product->content !!}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <h5 class="mb-3">Option Groups</h5>
                            @forelse($product->optionGroups as $group)
                                <div class="card mb-3">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <strong>{{ $group->name }}</strong>
                                        <span class="text-muted">{{ ucfirst($group->type) }}{{ $group->is_required ? ' | Required' : '' }}</span>
                                    </div>
                                    <div class="card-body">
                                        @if($group->values->isEmpty())
                                            <span class="text-muted">No option values.</span>
                                        @else
                                            <div class="table-responsive">
                                                <table class="table table-sm table-bordered mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Value</th>
                                                            <th>Price Impact</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($group->values as $value)
                                                            <tr>
                                                                <td>{{ $value->name }}</td>
                                                                <td class="text-nowrap">&euro;&nbsp;{{ number_format((float) $value->price_impact, 2, ',', '.') }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="alert alert-info mb-0">No option groups added.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade" id="productShowImagePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0">
                <div class="modal-header">
                    <h5 class="modal-title">Product Image</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center p-3">
                    <img src="" alt="Product preview" id="productShowImagePreviewModalImage" class="img-fluid product-preview-modal-image">
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            $(document).on('click', '.product-image-preview-trigger', function() {
                const imageUrl = $(this).data('full-image');

                if (!imageUrl) {
                    return;
                }

                $('#productShowImagePreviewModalImage').attr('src', imageUrl);
                $('#productShowImagePreviewModal').modal('show');
            });

            $('#productShowImagePreviewModal').on('hidden.bs.modal', function() {
                $('#productShowImagePreviewModalImage').attr('src', '');
            });
        });
    </script>
    <style>
        .product-detail-image {
            width: 100%;
            max-height: 320px;
            object-fit: contain;
            border-radius: 14px;
            border: 1px solid #dee2e6;
            background: #f8f9fa;
        }

        .product-image-preview-trigger {
            cursor: zoom-in;
        }

        .product-detail-image--placeholder {
            opacity: 0.92;
        }

        .product-detail-box {
            border: 1px solid #dee2e6;
            border-radius: 12px;
            padding: 14px 16px;
            background: #fff;
            height: 100%;
        }

        .product-detail-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #6c757d;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .product-detail-value {
            color: #212529;
            word-break: break-word;
        }

        .product-detail-richtext {
            color: #212529;
        }

        .product-detail-richtext > *:last-child {
            margin-bottom: 0;
        }

        .product-preview-modal-image {
            max-height: 70vh;
            border-radius: 14px;
        }
    </style>
@endsection
