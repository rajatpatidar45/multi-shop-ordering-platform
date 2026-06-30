@php
    $productType = old('product_type', $product->product_type ?? \App\Models\Product::TYPE_SALE);
    $alwaysAvailable = (bool) old('always_available', $product->always_available ?? false);
    $stockQuantity = old('stock_quantity', $product->stock_quantity ?? '');
    $editing = isset($product) && $product;
    $optionGroups = old('option_groups');
    $placeholderImageUrl = $productPlaceholderImageUrl ?? ("data:image/svg+xml;base64," . base64_encode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="220" viewBox="0 0 320 220">'
        . '<rect width="320" height="220" fill="#f3f4f6"/>'
        . '<path d="M105 145l32-38 24 28 22-18 32 28H105z" fill="#cbd5e1"/>'
        . '<circle cx="132" cy="86" r="14" fill="#d1d5db"/>'
        . '<text x="160" y="185" text-anchor="middle" font-family="Arial, sans-serif" font-size="18" fill="#6b7280">No Image</text>'
        . '</svg>'
    ));
    $currentImagePath = $product->image ?? null;
    $currentImageUrl = null;

    if (!empty($currentImagePath)) {
        $currentImageUrl = filter_var($currentImagePath, FILTER_VALIDATE_URL)
            ? $currentImagePath
            : asset('storage/' . ltrim($currentImagePath, '/'));
    }

    if ($optionGroups === null && $editing) {
        $optionGroups = $product->optionGroups->map(function ($group) {
            return [
                'name' => $group->name,
                'type' => $group->type,
                'is_required' => (int) $group->is_required,
                'values' => $group->values->map(function ($value) {
                    return [
                        'name' => $value->name,
                        'price_impact' => $value->price_impact,
                    ];
                })->toArray(),
            ];
        })->toArray();
    }

    if (empty($optionGroups)) {
        $optionGroups = [[
            'name' => '',
            'type' => 'radio',
            'is_required' => 0,
            'values' => [
                ['name' => '', 'price_impact' => '0.00'],
            ],
        ]];
    }
@endphp

<form action="{{ $formAction }}" method="post" enctype="multipart/form-data" class="row" id="productForm">
    @csrf
    <div class="col-lg-12 col-md-12">
        <div class="box-bg">
            <div class="bg_color row">
                <div class="col-lg-12 p-0">
                    <div class="row col-sm-12 col-lg-12 col-md-12">
                        @if(auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN && !($isContextShop ?? false))
                            <div class="col-sm-12 col-lg-6 col-xl-4">
                                <div class="form-group">
                                    <label for="product_shop_id" class="form-label">Shop</label>
                                    <select class="form-control @error('shop_id') is-invalid @enderror" id="product_shop_id" name="shop_id">
                                        <option value="">Select shop</option>
                                        @foreach($shops as $shop)
                                            <option value="{{ $shop->id }}" {{ old('shop_id', $product->shop_id ?? '') == $shop->id ? 'selected' : '' }}>
                                                {{ $shop->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('shop_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        @endif

                        <div class="col-sm-12 col-lg-6 col-xl-4">
                            <div class="form-group">
                                <label for="subcategory_id" class="form-label">Subcategory</label>
                                <select class="form-control @error('subcategory_id') is-invalid @enderror" id="subcategory_id" name="subcategory_id">
                                    <option value="">Select subcategory</option>
                                    @foreach($subcategories as $subcategory)
                                        <option value="{{ $subcategory->id }}"
                                            data-shop-id="{{ $subcategory->shop_id }}"
                                            {{ old('subcategory_id', $product->subcategory_id ?? '') == $subcategory->id ? 'selected' : '' }}>
                                            {{ $subcategory->name }}{{ $subcategory->category ? ' (' . $subcategory->category->name . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('subcategory_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-6 col-xl-4">
                            <div class="form-group">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                    value="{{ old('name', $product->name ?? '') }}" placeholder="Enter product name">
                                @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-6 col-xl-4">
                            <div class="form-group">
                                <label for="price" class="form-label">Price (optional)</label>
                                <input type="number" step="0.01" min="0" class="form-control @error('price') is-invalid @enderror" id="price" name="price"
                                    value="{{ old('price', $product->price ?? '') }}" placeholder="Defaults to 0.00">
                                @error('price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-6 col-xl-4">
                            <div class="form-group">
                                <label for="product_type" class="form-label">Product Type</label>
                                <select class="form-control @error('product_type') is-invalid @enderror" id="product_type" name="product_type">
                                    <option value="{{ \App\Models\Product::TYPE_SALE }}" {{ $productType === \App\Models\Product::TYPE_SALE ? 'selected' : '' }}>Sale</option>
                                    <option value="{{ \App\Models\Product::TYPE_RENT }}" {{ $productType === \App\Models\Product::TYPE_RENT ? 'selected' : '' }}>Rent</option>
                                </select>
                                @error('product_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-6 col-xl-4" id="alwaysAvailableField">
                            <div class="form-group h-100 d-flex flex-column justify-content-center">
                                <label class="form-label d-block" for="always_available_checkbox">Always Available</label>
                                <div class="custom-control custom-switch">
                                    <input type="hidden" name="always_available" value="0">
                                    <input
                                        type="checkbox"
                                        class="custom-control-input @error('always_available') is-invalid @enderror"
                                        id="always_available_checkbox"
                                        name="always_available"
                                        value="1"
                                        {{ $alwaysAvailable ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="always_available_checkbox">No fixed stock quantity</label>
                                </div>
                                @error('always_available')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-6 col-xl-4" id="stockQuantityField">
                            <div class="form-group">
                                <label for="stock_quantity" class="form-label">Stock Quantity (Rent)</label>
                                <input
                                    type="number"
                                    min="1"
                                    step="1"
                                    class="form-control @error('stock_quantity') is-invalid @enderror"
                                    id="stock_quantity"
                                    name="stock_quantity"
                                    value="{{ $stockQuantity }}"
                                    placeholder="Enter stock quantity">
                                @error('stock_quantity')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-6 col-xl-4" id="pickupStartDateField">
                            <div class="form-group">
                                <label for="pickup_start_date" class="form-label">Pickup Start Date</label>
                                <input type="date" class="form-control @error('pickup_start_date') is-invalid @enderror" id="pickup_start_date" name="pickup_start_date"
                                    value="{{ old('pickup_start_date', $product->pickup_start_date ?? '') }}">
                                @error('pickup_start_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-6 col-xl-4" id="pickupEndDateField">
                            <div class="form-group">
                                <label for="pickup_end_date" class="form-label">Pickup End Date</label>
                                <input type="date" class="form-control @error('pickup_end_date') is-invalid @enderror" id="pickup_end_date" name="pickup_end_date"
                                    value="{{ old('pickup_end_date', $product->pickup_end_date ?? '') }}">
                                @error('pickup_end_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-12 col-md-12">
                            <div class="form-group">
                                <label for="short_description" class="form-label">Short Description</label>
                                <input type="text" class="form-control @error('short_description') is-invalid @enderror" id="short_description" name="short_description"
                                    value="{{ old('short_description', $product->short_description ?? '') }}"
                                    placeholder="Short description">
                                @error('short_description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-12 col-md-12">
                            <div class="form-group">
                                <label for="content" class="form-label">Content</label>
                                <textarea class="form-control ckeditor-field @error('content') is-invalid @enderror" id="content" name="content" rows="6">{{ old('content', $product->content ?? '') }}</textarea>
                                @error('content')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-lg-12 col-md-12">
                            <div class="form-group">
                                <label for="image" class="form-label"><b>Image</b>&nbsp;<small>(Accepts JPG, PNG, JPEG, WEBP. Max 20 MB. Required ratio: 1:1 – e.g. 500×500)</small></label>
                                <div id="image-preview-grid" class="product-image-preview-grid mt-3"
                                    data-placeholder-image="{{ $placeholderImageUrl }}"
                                    data-current-image="{{ $currentImageUrl ?? '' }}"></div>
                                <input type="file" class="form-control mt-3 @error('image') is-invalid @enderror" id="image" name="image" accept="image/*">
                                @error('image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center">
                                    <h5 class="mb-0 mr-2">Option Groups</h5>
                                    <button type="button" class="btn btn-primary btn-sm option-icon-button" id="add-option-group" title="Add option group">+ Add</button>
                                </div>
                            </div>

                            <div id="option-groups-wrapper">
                                @foreach($optionGroups as $groupIndex => $group)
                                    <div class="card option-group-card mb-5" data-group-index="{{ $groupIndex }}">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <div class="d-flex align-items-center">
                                                <strong class="mr-2">Option Group</strong>
                                                <button type="button" class="btn btn-danger btn-sm option-icon-button remove-option-group" title="Remove option group">- Remove</button>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-sm-12 col-md-5">
                                                    <div class="form-group">
                                                        <label>Group Name</label>
                                                        <input type="text" class="form-control @error("option_groups.$groupIndex.name") is-invalid @enderror"
                                                            name="option_groups[{{ $groupIndex }}][name]"
                                                            value="{{ $group['name'] ?? '' }}"
                                                            placeholder="Example: Size">
                                                        @error("option_groups.$groupIndex.name")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>
                                                <div class="col-sm-12 col-md-4">
                                                    <div class="form-group">
                                                        <label>Type</label>
                                                        <select class="form-control @error("option_groups.$groupIndex.type") is-invalid @enderror" name="option_groups[{{ $groupIndex }}][type]">
                                                            <option value="radio" {{ ($group['type'] ?? '') === 'radio' ? 'selected' : '' }}>Radio</option>
                                                            <option value="checkbox" {{ ($group['type'] ?? '') === 'checkbox' ? 'selected' : '' }}>Checkbox</option>
                                                            <option value="dropdown" {{ ($group['type'] ?? '') === 'dropdown' ? 'selected' : '' }}>Dropdown</option>
                                                            <!-- <option value="text" {{ ($group['type'] ?? '') === 'text' ? 'selected' : '' }}>Text</option> -->
                                                        </select>
                                                        @error("option_groups.$groupIndex.type")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                        @error("option_groups.$groupIndex.values")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>
                                                <div class="col-sm-12 col-md-3">
                                                    <div class="form-group d-flex justify-content-center align-items-center h-100 pt-4">
                                                        <label class="mb-0 mr-2">Required</label>
                                                        <div class="custom-control custom-switch">
                                                            <input type="hidden" name="option_groups[{{ $groupIndex }}][is_required]" value="0">
                                                            <input type="checkbox"
                                                                class="custom-control-input"
                                                                id="groupRequired{{ $groupIndex }}"
                                                                name="option_groups[{{ $groupIndex }}][is_required]"
                                                                value="1"
                                                                {{ !empty($group['is_required']) ? 'checked' : '' }}>
                                                            <label class="custom-control-label" for="groupRequired{{ $groupIndex }}"></label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div class="d-flex align-items-center">
                                                    <h6 class="mb-0 mr-2">Option Values</h6>
                                                    <button type="button" class="btn btn-secondary btn-sm option-icon-button add-option-value" title="Add option value">+ Add</button>
                                                </div>
                                            </div>

                                            <div class="option-values-wrapper">
                                                @foreach(($group['values'] ?? []) as $valueIndex => $value)
                                                    <div class="row option-value-row mb-2" data-value-index="{{ $valueIndex }}">
                                                        <div class="col-sm-12 col-md-6">
                                                            <input type="text" class="form-control @error("option_groups.$groupIndex.values.$valueIndex.name") is-invalid @enderror"
                                                                name="option_groups[{{ $groupIndex }}][values][{{ $valueIndex }}][name]"
                                                                value="{{ $value['name'] ?? '' }}"
                                                                placeholder="Value name">
                                                            @error("option_groups.$groupIndex.values.$valueIndex.name")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                        </div>
                                                        <div class="col-sm-12 col-md-4">
                                                            <input type="number" step="0.01" class="form-control @error("option_groups.$groupIndex.values.$valueIndex.price_impact") is-invalid @enderror"
                                                                name="option_groups[{{ $groupIndex }}][values][{{ $valueIndex }}][price_impact]"
                                                                value="{{ $value['price_impact'] ?? '0.00' }}"
                                                                placeholder="Price impact">
                                                            @error("option_groups.$groupIndex.values.$valueIndex.price_impact")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                        </div>
                                                        <div class="col-sm-12 col-md-2 d-flex align-items-center justify-content-end">
                                                            <button type="button" class="btn btn-danger btn-sm option-icon-button remove-option-value" title="Remove option value">- Remove</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                            <div class="form-group d-flex justify-content-center align-items-center">
                                <label class="mb-0 mr-2" for="productActiveSwitch">Active</label>
                                <div class="custom-control custom-switch">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" class="custom-control-input" id="productActiveSwitch" name="is_active" value="1"
                                        {{ old('is_active', $product->is_active ?? 0) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="productActiveSwitch"></label>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-12 col-md-6 col-sm-6 mt-2">
                            <div class="form-group text-center">
                                <a href="{{ $backRoute }}" class="btn btn-secondary">Go Back</a>
                                <button type="submit" class="btn btn-primary mx-2">Save Product</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<div id="productFormImageLightbox" class="product-image-lightbox" aria-hidden="true">
    <button type="button" class="product-image-lightbox-close" id="productFormImageLightboxClose" aria-label="Close preview">
        &times;
    </button>
    <div class="product-image-lightbox-inner">
        <img src="" alt="Product preview" id="productFormImageLightboxImage" class="product-preview-modal-image">
    </div>
</div>

@push('page-scripts')
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const editors = [];

            document.querySelectorAll('.ckeditor-field').forEach(function (element) {
                if (window.ClassicEditor) {
                    ClassicEditor.create(element)
                        .then(function (editor) {
                            editors.push(editor);
                        })
                        .catch(function () {});
                }
            });

            const shopSelect = document.getElementById('product_shop_id');
            const subCategorySelect = document.getElementById('subcategory_id');
            const optionGroupsWrapper = document.getElementById('option-groups-wrapper');
            const addGroupButton = document.getElementById('add-option-group');
            const productForm = document.getElementById('productForm');
            const imageInput = document.getElementById('image');
            const imagePreviewGrid = document.getElementById('image-preview-grid');
            const productTypeSelect = document.getElementById('product_type');
            const alwaysAvailableField = document.getElementById('alwaysAvailableField');
            const alwaysAvailableCheckbox = document.getElementById('always_available_checkbox');
            const stockQuantityField = document.getElementById('stockQuantityField');
            const stockQuantityInput = document.getElementById('stock_quantity');
            const pickupStartDateField = document.getElementById('pickupStartDateField');
            const pickupEndDateField = document.getElementById('pickupEndDateField');
            const pickupStartDateInput = document.getElementById('pickup_start_date');
            const pickupEndDateInput = document.getElementById('pickup_end_date');

            function createImageCard(src, labelText, isPlaceholder = false) {
                const previewCard = document.createElement('div');
                previewCard.className = `product-image-preview-card${isPlaceholder ? ' is-placeholder' : ''}`;

                const image = document.createElement('img');
                image.className = 'product-image-preview';
                image.alt = labelText;
                image.src = src;
                image.dataset.fullImage = isPlaceholder ? '' : src;

                if (!isPlaceholder) {
                    image.classList.add('product-image-preview-trigger');
                }

                if (!isPlaceholder) {
                    image.onerror = function () {
                        image.src = imagePreviewGrid.dataset.placeholderImage;
                        image.dataset.fullImage = '';
                        image.classList.remove('product-image-preview-trigger');
                    };
                }

                const label = document.createElement('span');
                label.className = 'product-image-preview-name';
                // label.textContent = labelText;

                previewCard.appendChild(image);
                previewCard.appendChild(label);

                return previewCard;
            }

            function renderInitialImageState() {
                if (!imagePreviewGrid) {
                    return;
                }

                imagePreviewGrid.innerHTML = '';

                if (imagePreviewGrid.dataset.currentImage) {
                    imagePreviewGrid.appendChild(createImageCard(imagePreviewGrid.dataset.currentImage, 'Current image'));
                    return;
                }

                imagePreviewGrid.appendChild(createImageCard(imagePreviewGrid.dataset.placeholderImage, 'No image selected', true));
            }

            function renderImagePreviews() {
                if (!imageInput || !imagePreviewGrid) {
                    return;
                }

                imagePreviewGrid.innerHTML = '';

                const file = imageInput.files && imageInput.files[0];

                if (!file) {
                    renderInitialImageState();
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (event) {
                    const previewSrc = typeof event.target?.result === 'string' ? event.target.result : '';
                    if (!previewSrc) {
                        renderInitialImageState();
                        return;
                    }
                    const image = createImageCard(previewSrc, file.name);
                    imagePreviewGrid.appendChild(image);
                };
                reader.onerror = function () {
                    renderInitialImageState();
                };
                reader.readAsDataURL(file);
            }

            function toggleStockQuantityField() {
                if (!productTypeSelect || !stockQuantityField || !stockQuantityInput || !alwaysAvailableField || !alwaysAvailableCheckbox) {
                    return;
                }

                const isRentProduct = productTypeSelect.value === '{{ \App\Models\Product::TYPE_RENT }}';
                const isAlwaysAvailable = alwaysAvailableCheckbox.checked;

                alwaysAvailableField.style.display = isRentProduct ? '' : 'none';
                stockQuantityField.style.display = isRentProduct && !isAlwaysAvailable ? '' : 'none';
                stockQuantityInput.disabled = !isRentProduct || isAlwaysAvailable;

                if (!isRentProduct || isAlwaysAvailable) {
                    stockQuantityInput.value = '';
                }
            }

            function togglePickupDateFields() {
                if (!productTypeSelect || !pickupStartDateField || !pickupEndDateField || !pickupStartDateInput || !pickupEndDateInput) {
                    return;
                }

                const isRentProduct = productTypeSelect.value === '{{ \App\Models\Product::TYPE_RENT }}';

                pickupStartDateField.style.display = isRentProduct ? '' : 'none';
                pickupEndDateField.style.display = isRentProduct ? '' : 'none';

                pickupStartDateInput.disabled = !isRentProduct;
                pickupEndDateInput.disabled = !isRentProduct;
                // pickupStartDateInput.required = isRentProduct;
                // pickupEndDateInput.required = isRentProduct;

                if (!isRentProduct) {
                    pickupStartDateInput.value = '';
                    pickupEndDateInput.value = '';
                }
            }

            function filterSubcategories() {
                if (!shopSelect || !subCategorySelect) {
                    return;
                }

                const selectedShopId = shopSelect.value;

                Array.from(subCategorySelect.options).forEach(function (option) {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }

                    option.hidden = selectedShopId && option.dataset.shopId !== selectedShopId;
                });

                if (subCategorySelect.selectedOptions[0] && subCategorySelect.selectedOptions[0].hidden) {
                    subCategorySelect.value = '';
                }
            }

            function valueTemplate(groupIndex, valueIndex) {
                return `
                    <div class="row option-value-row mb-2" data-value-index="${valueIndex}">
                        <div class="col-sm-12 col-md-6">
                            <input type="text" class="form-control" name="option_groups[${groupIndex}][values][${valueIndex}][name]" placeholder="Value name">
                        </div>
                        <div class="col-sm-12 col-md-4">
                            <input type="number" step="0.01" class="form-control" name="option_groups[${groupIndex}][values][${valueIndex}][price_impact]" value="0.00" placeholder="Price impact">
                        </div>
                        <div class="col-sm-12 col-md-2 d-flex align-items-center justify-content-end">
                            <button type="button" class="btn btn-danger btn-sm option-icon-button remove-option-value" title="Remove option value">- Remove</button>
                        </div>
                    </div>
                `;
            }

            function groupTemplate(groupIndex) {
                return `
                    <div class="card option-group-card mb-5" data-group-index="${groupIndex}">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <strong class="mr-2">Option Group</strong>
                                <button type="button" class="btn btn-danger btn-sm option-icon-button remove-option-group" title="Remove option group">- Remove</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-sm-12 col-md-5">
                                    <div class="form-group">
                                        <label>Group Name</label>
                                        <input type="text" class="form-control" name="option_groups[${groupIndex}][name]" placeholder="Example: Size">
                                    </div>
                                </div>
                                <div class="col-sm-12 col-md-4">
                                    <div class="form-group">
                                        <label>Type</label>
                                        <select class="form-control" name="option_groups[${groupIndex}][type]">
                                            <option value="radio">Radio</option>
                                            <option value="checkbox">Checkbox</option>
                                            <option value="dropdown">Dropdown</option>
                                            <option value="text">Text</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-12 col-md-3">
                                    <div class="form-group d-flex justify-content-center align-items-center h-100 pt-4">
                                        <label class="mb-0 mr-2">Required</label>
                                        <div class="custom-control custom-switch">
                                            <input type="hidden" name="option_groups[${groupIndex}][is_required]" value="0">
                                            <input type="checkbox" class="custom-control-input" id="groupRequired${groupIndex}" name="option_groups[${groupIndex}][is_required]" value="1">
                                            <label class="custom-control-label" for="groupRequired${groupIndex}"></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center">
                                    <h6 class="mb-0 mr-2">Option Values</h6>
                                    <button type="button" class="btn btn-secondary btn-sm option-icon-button add-option-value" title="Add option value">+ Add</button>
                                </div>
                            </div>
                            <div class="option-values-wrapper">
                                ${valueTemplate(groupIndex, 0)}
                            </div>
                        </div>
                    </div>
                `;
            }

            if (shopSelect) {
                shopSelect.addEventListener('change', filterSubcategories);
                filterSubcategories();
            }

            if (imageInput) {
                imageInput.addEventListener('change', renderImagePreviews);
            }

            renderInitialImageState();
            toggleStockQuantityField();
            togglePickupDateFields();

            if (productTypeSelect) {
                productTypeSelect.addEventListener('change', toggleStockQuantityField);
                productTypeSelect.addEventListener('change', togglePickupDateFields);
            }

            if (alwaysAvailableCheckbox) {
                alwaysAvailableCheckbox.addEventListener('change', toggleStockQuantityField);
            }

            if (addGroupButton) {
                addGroupButton.addEventListener('click', function () {
                    const groupIndex = optionGroupsWrapper.querySelectorAll('.option-group-card').length;
                    optionGroupsWrapper.insertAdjacentHTML('beforeend', groupTemplate(groupIndex));
                });
            }

            optionGroupsWrapper.addEventListener('click', function (event) {
                if (event.target.classList.contains('remove-option-group')) {
                    event.target.closest('.option-group-card').remove();
                }

                if (event.target.classList.contains('add-option-value')) {
                    const card = event.target.closest('.option-group-card');
                    const groupIndex = card.dataset.groupIndex;
                    const wrapper = card.querySelector('.option-values-wrapper');
                    const valueIndex = wrapper.querySelectorAll('.option-value-row').length;
                    wrapper.insertAdjacentHTML('beforeend', valueTemplate(groupIndex, valueIndex));
                }

                if (event.target.classList.contains('remove-option-value')) {
                    const wrapper = event.target.closest('.option-values-wrapper');
                    if (wrapper.querySelectorAll('.option-value-row').length > 1) {
                        event.target.closest('.option-value-row').remove();
                    }
                }
            });

            const productFormImageLightbox = document.getElementById('productFormImageLightbox');
            const productFormImageLightboxImage = document.getElementById('productFormImageLightboxImage');
            const productFormImageLightboxClose = document.getElementById('productFormImageLightboxClose');

            function openImageLightbox(imageUrl) {
                if (!productFormImageLightbox || !productFormImageLightboxImage || !imageUrl) {
                    return;
                }

                productFormImageLightboxImage.src = imageUrl;
                productFormImageLightbox.classList.add('is-open');
                productFormImageLightbox.setAttribute('aria-hidden', 'false');
                document.body.classList.add('product-lightbox-open');
            }

            function closeImageLightbox() {
                if (!productFormImageLightbox || !productFormImageLightboxImage) {
                    return;
                }

                productFormImageLightbox.classList.remove('is-open');
                productFormImageLightbox.setAttribute('aria-hidden', 'true');
                productFormImageLightboxImage.src = '';
                document.body.classList.remove('product-lightbox-open');
            }

            $(document).on('click', '.product-image-preview-trigger', function() {
                const imageUrl = this.dataset.fullImage || this.src;
                openImageLightbox(imageUrl);
            });

            if (productFormImageLightboxClose) {
                productFormImageLightboxClose.addEventListener('click', closeImageLightbox);
            }

            if (productFormImageLightbox) {
                productFormImageLightbox.addEventListener('click', function(event) {
                    if (event.target === productFormImageLightbox) {
                        closeImageLightbox();
                    }
                });
            }

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeImageLightbox();
                }
            });

            if (productForm) {
                productForm.addEventListener('submit', function () {
                    editors.forEach(function (editor) {
                        editor.updateSourceElement();
                    });
                });
            }
        });
    </script>
    <style>
        .option-icon-button {
            min-width: 42px;
            min-height: 42px;
            font-weight: 700;
            font-size: 1.25rem;
            padding: 0.45rem 0.75rem;
            border-radius: 999px;
            line-height: 1;
        }

        .product-image-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
        }

        .product-image-preview-card {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 10px;
            background: #fff;
        }

        .product-image-preview-card.is-placeholder {
            border-style: dashed;
            border-color: #9ca3af;
            background: #f9fafb;
        }

        .product-image-preview {
            width: 100%;
            /* height: 110px; */
            /* object-fit: cover; */
            border-radius: 8px;
            display: block;
            margin-bottom: 8px;
        }

        .product-image-preview-trigger {
            cursor: zoom-in;
        }

        .product-image-preview-name {
            display: block;
            font-size: 0.85rem;
            color: #6b7280;
            overflow-wrap: anywhere;
        }

        .product-form-container {
            max-width: none;
            width: 100%;
        }

        .card.option-group-card {
            border-width: 2px !important;
            border-style: solid !important;
            border-color: #1f2937 !important;
            border-radius: 14px;
            box-shadow: none !important;
            background: #fff;
            overflow: hidden;
        }

        .card.option-group-card .card-header {
            background: #fff;
            border-bottom: 1px solid #374151 !important;
        }

        .card.option-group-card .card-body {
            background: #fff;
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
@endpush
