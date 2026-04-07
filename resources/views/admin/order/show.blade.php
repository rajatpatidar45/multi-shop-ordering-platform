@extends('admin.layout.app')

@section('content')
    @php
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $backRoute = $currentShop ? route('admin.shop.order.index', $shopRouteValue) : route('order.index');
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Order Details</h3>
                    <a href="{{ $backRoute }}" class="btn btn-secondary btn-sm">Back</a>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <table class="table table-sm table-bordered">
                                <tbody>
                                    <tr>
                                        <th style="width: 180px;">Order #</th>
                                        <td>{{ $order->order_number }}</td>
                                    </tr>
                                    <tr>
                                        <th>Shop</th>
                                        <td>{{ $order->shop?->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Status</th>
                                        <td>{{ ucfirst($order->status) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Price</th>
                                        <td>{{ number_format((float) $order->total_price, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Ordered At</th>
                                        <td>{{ $order->created_at?->format('d M Y h:i A') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="col-lg-6">
                            <table class="table table-sm table-bordered">
                                <tbody>
                                    <tr>
                                        <th style="width: 180px;">Customer Name</th>
                                        <td>{{ $order->customer_name }}</td>
                                    </tr>
                                    <tr>
                                        <th>Customer Email</th>
                                        <td>{{ $order->customer_email }}</td>
                                    </tr>
                                    <tr>
                                        <th>Customer Phone</th>
                                        <td>{{ $order->customer_phone }}</td>
                                    </tr>
                                    <tr>
                                        <th>Pickup Info</th>
                                        <td>{{ $order->pickup_info ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Notes</th>
                                        <td>{{ $order->notes ?: '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-12">
                            <h5>Order Items</h5>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Base Price</th>
                                            <th>Quantity</th>
                                            <th>Option Price</th>
                                            <th>Total Price</th>
                                            <th>Selected Options</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($order->items as $item)
                                            @php
                                                $optionUnitPrices = $item->options->map(fn($option) => (float) $option->price_impact)->values();
                                                $optionBreakdown = $optionUnitPrices->map(fn($price) => number_format($price, 2))->implode(' + ');
                                                $optionUnitTotal = (float) $item->options->sum('price_impact');
                                                $optionLineTotal = $optionUnitTotal * (int) $item->quantity;
                                            @endphp
                                            <tr>
                                                <td>{{ $item->product_name_snapshot }}</td>
                                                <td>{{ number_format((float) $item->base_price, 2) }}</td>
                                                <td>{{ $item->quantity }}</td>
                                                <td>
                                                    {{ number_format($optionLineTotal, 2) }}
                                                </td>
                                                <td>{{ number_format((float) $item->line_total, 2) }}</td>
                                                <td>
                                                    @if($item->options->isEmpty())
                                                        -
                                                    @else
                                                        <div class="order-option-list">
                                                            @foreach($item->options as $option)
                                                                <div class="d-flex justify-content-between align-items-start border-bottom py-1">
                                                                    <div class="pr-2">
                                                                        <strong>{{ $option->option_group_name_snapshot }}</strong>:
                                                                        {{ $option->option_value_name_snapshot ?: ($option->text_value ?: '-') }}
                                                                    </div>
                                                                    <span class="badge badge-light border text-dark">
                                                                        Price: {{ number_format((float) $option->price_impact, 2) }}
                                                                    </span>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                        <div class="mt-2 p-2 border rounded bg-light">
                                                            <strong>Selection Option Price:</strong>
                                                            {{ number_format($optionLineTotal, 2) }}
                                                            <small class="d-block text-muted">
                                                                Per unit:
                                                                {{ $optionBreakdown !== '' ? $optionBreakdown . ' = ' : '' }}{{ number_format($optionUnitTotal, 2) }}
                                                            </small>
                                                            <small class="d-block text-muted">
                                                                Multiply by quantity:
                                                                {{ number_format($optionUnitTotal, 2) }} x {{ (int) $item->quantity }} = {{ number_format($optionLineTotal, 2) }}
                                                            </small>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center">No items found for this order.</td>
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
@endsection
