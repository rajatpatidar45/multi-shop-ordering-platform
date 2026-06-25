@extends('admin.layout.app')

@section('content')
    @php
        $isContextShop = $isContextShop ?? false;
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $formAction = $currentShop
            ? route('admin.shop.category.update', [$shopRouteValue, $category])
            : route('category.update', $category);
        $backRoute = $currentShop
            ? route('admin.shop.category.index', $shopRouteValue)
            : route('category.index');
    @endphp
    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Edit Category</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ $formAction }}" method="post" enctype="multipart/form-data" class="row" id="categoryForm">
                            @csrf
                            <div class="col-lg-12 col-md-12">
                                <div class="box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-12 p-0">
                                            <div class="row col-sm-12 col-lg-12 col-md-12 justify-content-start">
                                                @if(auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN && ! $isContextShop)
                                                    <div class="col-sm-12 col-lg-8 col-md-10">
                                                        <div class="form-group">
                                                            <label for="shop_id" class="form-label">Shop</label>
                                                            <select class="form-control" id="shop_id" name="shop_id">
                                                                <option value="">Select shop</option>
                                                                @foreach($shops as $shop)
                                                                    <option value="{{ $shop->id }}" {{ old('shop_id', $category->shop_id) == $shop->id ? 'selected' : '' }}>
                                                                        {{ $shop->name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            @error('shop_id')<span class="error">{{ $message }}</span>@enderror
                                                        </div>
                                                    </div>
                                                @endif

                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group row align-items-center justify-content-start mb-0">
                                                        <label for="name" class="form-label col-sm-12 col-md-3 col-lg-2 mb-md-0">Name</label>
                                                        <div class="col-sm-12 col-md-9 col-lg-10">
                                                            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $category->name) }}" placeholder="Enter category name">
                                                        </div>
                                                        @error('name')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group row align-items-center justify-content-start mb-0">
                                                        <label for="icon" class="form-label col-sm-12 col-md-3 col-lg-2 mb-md-0">Icon</label>
                                                        <div class="col-sm-12 col-md-9 col-lg-10">
                                                            <img id="iconPreview" src="{{ $category->icon ? asset('storage/' . $category->icon) : '#' }}" alt="Category icon preview" class="{{ $category->icon ? 'd-block' : 'd-none' }} mb-2" style="width: 80px; height: 80px; object-fit: contain;">
                                                            <input type="file" class="form-control-file @error('icon') is-invalid @enderror" id="icon" name="icon" accept="image/png,image/jpeg,image/webp">
                                                            <small class="form-text text-muted">Optional. Uploading a new icon replaces the current one.</small>
                                                        </div>
                                                        @error('icon')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 col-lg-12 col-md-12 mt-3">
                                                    <div class="form-group">
                                                        <label for="description" class="form-label">Description</label>
                                                        <textarea class="form-control ckeditor-field @error('description') is-invalid @enderror" id="description" name="description" rows="6">{{ old('description', $category->description) }}</textarea>
                                                        @error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 mt-4">
                                                    <div class="form-group d-flex justify-content-center align-items-center">
                                                        <label class="mb-0 mr-2" for="customSwitch3">Active</label>
                                                        <div class="custom-control custom-switch">
                                                            <input type="hidden" name="is_active" value="0">
                                                            <input type="checkbox" class="custom-control-input" id="customSwitch3" name="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}>
                                                            <label class="custom-control-label" for="customSwitch3"></label>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 mt-2">
                                                    <div class="form-group text-center">
                                                        <a href="{{ $backRoute }}" class="btn btn-secondary">Go Back</a>
                                                        <button type="submit" class="btn btn-primary mx-2">Submit</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('page-scripts')
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const editors = [];
            const categoryForm = document.getElementById('categoryForm');
            const iconInput = document.getElementById('icon');
            const iconPreview = document.getElementById('iconPreview');

            if (iconInput && iconPreview) {
                iconInput.addEventListener('change', function () {
                    const [file] = iconInput.files || [];
                    if (!file) {
                        return;
                    }

                    iconPreview.src = URL.createObjectURL(file);
                    iconPreview.classList.remove('d-none');
                    iconPreview.classList.add('d-block');
                });
            }

            document.querySelectorAll('.ckeditor-field').forEach(function (element) {
                if (window.ClassicEditor) {
                    ClassicEditor.create(element)
                        .then(function (editor) {
                            editors.push(editor);
                        })
                        .catch(function () {});
                }
            });

            if (categoryForm) {
                categoryForm.addEventListener('submit', function () {
                    editors.forEach(function (editor) {
                        editor.updateSourceElement();
                    });
                });
            }
        });
    </script>
@endpush
