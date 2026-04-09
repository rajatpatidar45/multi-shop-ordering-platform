@extends('admin.layout.app')

@section('content')
    @php
        $isContextShop = $isContextShop ?? false;
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $formAction = $currentShop
            ? route('admin.shop.subcategory.update', [$shopRouteValue, $subcategory])
            : route('subcategory.update', $subcategory);
        $backRoute = $currentShop
            ? route('admin.shop.subcategory.index', $shopRouteValue)
            : route('subcategory.index');
    @endphp

    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Edit Subcategory</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ $formAction }}" method="post" class="row">
                            @csrf
                            <div class="col-lg-12 col-md-12">
                                <div class="box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-12 p-0">
                                            <div class="row col-sm-12 col-lg-12 col-md-12">
                                                @if(auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN && ! $isContextShop)
                                                    <div class="col-sm-12 col-lg-6 col-md-6">
                                                        <div class="form-group">
                                                            <label for="shop_id" class="form-label">Shop</label>
                                                            <select class="form-control" id="shop_id" name="shop_id">
                                                                <option value="">Select shop</option>
                                                                @foreach($shops as $shop)
                                                                    <option value="{{ $shop->id }}" {{ old('shop_id', $subcategory->shop_id) == $shop->id ? 'selected' : '' }}>
                                                                        {{ $shop->name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            @error('shop_id')<span class="error">{{ $message }}</span>@enderror
                                                        </div>
                                                    </div>
                                                @endif

                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group">
                                                        <label for="category_id" class="form-label">Category</label>
                                                        <select class="form-control" id="category_id" name="category_id">
                                                            <option value="">Select category</option>
                                                            @foreach($categories as $category)
                                                                <option value="{{ $category->id }}" {{ old('category_id', $subcategory->category_id) == $category->id ? 'selected' : '' }}>
                                                                    {{ $category->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        @error('category_id')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group">
                                                        <label for="name" class="form-label">Name</label>
                                                        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $subcategory->name) }}" placeholder="Enter subcategory name">
                                                        @error('name')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                                                    <div class="form-group d-flex justify-content-center align-items-center">
                                                        <label class="mb-0 mr-2" for="subcategoryActiveSwitch">Active</label>
                                                        <div class="custom-control custom-switch">
                                                            <input type="hidden" name="is_active" value="0">
                                                            <input type="checkbox" class="custom-control-input" id="subcategoryActiveSwitch" name="is_active" value="1" {{ old('is_active', $subcategory->is_active) ? 'checked' : '' }}>
                                                            <label class="custom-control-label" for="subcategoryActiveSwitch"></label>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-lg-12 col-md-6 col-sm-6 mt-2">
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
