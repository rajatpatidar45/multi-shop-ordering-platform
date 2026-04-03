@extends('admin.layout.app')

@section('content')
    @php
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $backRoute = $currentShop ? route('admin.shop.product.index', $shopRouteValue) : route('product.index');
    @endphp

    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid product-form-container px-0">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Edit Product</h5>
                    </div>
                    <div class="card-body">
                        @include('admin.product._form', ['backRoute' => $backRoute])
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
