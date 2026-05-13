<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $shop->name }} - Restricted Access</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body {
            min-height: 100vh;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #111827;
        }

        .shop-access-card {
            width: 100%;
            max-width: 460px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }

        .shop-access-card .card-body {
            padding: 24px;
        }

        .shop-access-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .shop-access-subtitle {
            color: #6b7280;
            margin-bottom: 18px;
        }
    </style>
</head>
<body>
    <div class="card shop-access-card">
        <div class="card-body">
            <h1 class="shop-access-title">{{ $shop->name }}</h1>
            <p class="shop-access-subtitle">This shop is restricted. Enter passcode to continue.</p>

            @if($errors->has('shop_pass'))
                <div class="alert alert-danger py-2">
                    {{ $errors->first('shop_pass') }}
                </div>
            @endif

            <form action="{{ route($verifyRouteName ?? 'shop.access.verify', ['shopSubdomain' => $routeShop ?? request()->route('shopSubdomain')]) }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="shop_pass">Shop Passcode</label>
                    <input
                        type="password"
                        id="shop_pass"
                        name="shop_pass"
                        class="form-control"
                        autocomplete="current-password"
                        placeholder="Enter shop passcode"
                        required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Submit</button>
            </form>
        </div>
    </div>
</body>
</html>
