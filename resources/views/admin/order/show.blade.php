@extends('admin.layout.app')

@section('content')
    @php
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $backRoute = $currentShop ? route('admin.shop.order.index', $shopRouteValue) : route('order.index');
        $formatCurrency = static fn ($amount) => '&euro;' . number_format((float) $amount, 2);
        $status = strtolower((string) $order->status);
        $statusTone = match ($status) {
            'pending', 'new', 'preparing', 'confirmed' => 'warning',
            'completed', 'ready' => 'success',
            'cancelled' => 'danger',
            default => 'primary',
        };

        $itemBaseSubtotal = (float) $order->items->sum(fn ($item) => ((float) $item->base_price) * ((int) $item->quantity));
        $itemExtrasSubtotal = (float) $order->items->sum(function ($item) {
            $optionUnitTotal = (float) $item->options->sum('price_impact');
            return $optionUnitTotal * (int) $item->quantity;
        });
        $grandTotal = (float) $order->total_price;

        $pickupDateTime = $order->pickup_info ?: '-';
        $pickupLocation = null;
        if (is_string($order->pickup_info) && str_contains($order->pickup_info, '|')) {
            $pickupParts = array_values(array_filter(array_map('trim', explode('|', $order->pickup_info))));
            if (count($pickupParts) > 0) {
                $pickupDateTime = $pickupParts[0];
            }
            if (count($pickupParts) > 1) {
                $pickupLocation = $pickupParts[1];
            }
        }
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="order-detail-wrapper">
                <div class="order-detail-card mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start">
                        <div>
                            <div class="d-flex flex-wrap align-items-center mb-2">
                                <h2 class="order-title mb-0 mr-2">Order #{{ $order->order_number }}</h2>
                                <span class="order-status-badge status-pill status-pill--{{ $statusTone }}">{{ ucfirst($order->status) }}</span>
                            </div>

                            <div class="order-meta-line">
                                <i class="fa fa-map-marker mr-2"></i>
                                <span>{{ $order->shop?->name ?: '-' }}</span>
                            </div>
                            <div class="order-meta-line">
                                <i class="fa fa-clock-o mr-2"></i>
                                <span>{{ $order->created_at?->format('d M Y - h:i A') ?: '-' }}</span>
                            </div>
                        </div>

                        <div class="text-right mt-2 mt-md-0">
                            <div class="order-total-label">Total: {!! $formatCurrency($grandTotal) !!}</div>
                            <a href="{{ $backRoute }}" class="btn btn-light btn-sm border mt-2">Back</a>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-5">
                        <div class="order-detail-card mb-3">
                            <h4 class="section-title">Customer</h4>
                            <p class="mb-1 font-weight-bold">{{ $order->customer_name ?: '-' }}</p>
                            <p class="mb-1 text-muted">{{ $order->customer_email ?: '-' }}</p>
                            <p class="mb-0 text-muted">{{ $order->customer_phone ?: '-' }}</p>
                        </div>

                        <div class="order-detail-card mb-3">
                            <h4 class="section-title">Order Items</h4>

                            @forelse($order->items as $item)
                                @php
                                    $quantity = (int) $item->quantity;
                                    $basePrice = (float) $item->base_price;
                                    $optionUnitTotal = (float) $item->options->sum('price_impact');
                                    $extrasPerItem = $optionUnitTotal;
                                    $extrasLineTotal = $optionUnitTotal * $quantity;
                                    $lineTotal = (float) $item->line_total;
                                @endphp

                                <div class="order-item-block {{ $loop->last ? 'mb-0' : '' }}">
                                    <h5 class="item-name mb-2">{{ $item->product_name_snapshot }}</h5>
                                    <div class="item-meta">Base price: {!! $formatCurrency($basePrice) !!}</div>
                                    <div class="item-meta">Quantity: {{ $quantity }}</div>

                                    @if($item->options->isNotEmpty())
                                        <div class="item-subheading mt-2">Extras:</div>
                                        @foreach($item->options as $option)
                                            <div class="d-flex justify-content-between align-items-start item-extra-row">
                                                <div class="pr-2">
                                                    <span class="item-extra-plus">+</span>
                                                    {{ $option->option_value_name_snapshot ?: ($option->text_value ?: '-') }}
                                                </div>
                                                <strong>{!! $formatCurrency($option->price_impact) !!}</strong>
                                            </div>
                                        @endforeach
                                        <div class="d-flex justify-content-between align-items-center item-extra-subtotal">
                                            <span>Extras subtotal (per item): {!! $formatCurrency($extrasPerItem) !!}</span>
                                            <strong>{!! $formatCurrency($extrasLineTotal) !!}</strong>
                                        </div>
                                    @endif

                                    <div class="d-flex justify-content-between align-items-center item-line-total mt-2">
                                        <span>Item total:</span>
                                        <strong>{!! $formatCurrency($lineTotal) !!}</strong>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted mb-0">No items found for this order.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="order-detail-card mb-3">
                            <h4 class="section-title">Pickup</h4>
                            <div class="order-meta-line">
                                <i class="fa fa-calendar-o mr-2"></i>
                                <span>{{ $pickupDateTime }}</span>
                            </div>
                            @if($pickupLocation)
                                <div class="order-meta-line">
                                    <i class="fa fa-map-marker mr-2"></i>
                                    <span>{{ $pickupLocation }}</span>
                                </div>
                            @endif

                            <hr class="my-3">

                            <h5 class="item-subheading mb-2">Note</h5>
                            <p class="mb-0 text-muted">{{ $order->notes ?: '-' }}</p>
                        </div>

                        <div class="order-detail-card mb-3">
                            <h4 class="section-title">Summary</h4>
                            <div class="summary-row">
                                <span>Items subtotal:</span>
                                <strong>{!! $formatCurrency($itemBaseSubtotal) !!}</strong>
                            </div>
                            <div class="summary-row">
                                <span>Extras subtotal:</span>
                                <strong>{!! $formatCurrency($itemExtrasSubtotal) !!}</strong>
                            </div>
                            <div class="summary-row summary-row-total">
                                <span>Total:</span>
                                <strong>{!! $formatCurrency($grandTotal) !!}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <style>
        .order-detail-wrapper {
            padding: 0.4rem;
        }

        .order-detail-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 22px 24px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .order-title {
            font-size: 2rem;
            font-weight: 700;
            color: #111827;
            line-height: 1.2;
        }

        .order-status-badge {
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.45rem 0.75rem;
            display: inline-flex;
            align-items: center;
            line-height: 1;
        }

        .status-pill--warning {
            background: #fef3c7;
            color: #92400e;
        }

        .status-pill--success {
            background: #dcfce7;
            color: #166534;
        }

        .status-pill--danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-pill--primary {
            background: #dbeafe;
            color: #1e40af;
        }

        .order-total-label {
            font-size: 2rem;
            font-weight: 700;
            color: #111827;
            line-height: 1.2;
        }

        .order-meta-line {
            display: flex;
            align-items: center;
            color: #4b5563;
            margin-bottom: 0.35rem;
            font-size: 1.1rem;
        }

        .section-title {
            font-size: 2rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 1rem;
        }

        .order-item-block {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 12px;
            background: #fcfcfd;
        }

        .item-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: #111827;
        }

        .item-meta,
        .item-subheading,
        .item-extra-row,
        .item-extra-subtotal,
        .item-line-total,
        .summary-row {
            font-size: 1.05rem;
            color: #374151;
        }

        .item-subheading {
            font-weight: 700;
            color: #111827;
        }

        .item-extra-plus {
            color: #2563eb;
            font-weight: 700;
            margin-right: 0.35rem;
        }

        .item-extra-subtotal {
            margin-top: 8px;
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
        }

        .item-line-total {
            padding-top: 10px;
            margin-top: 8px;
            border-top: 1px solid #e5e7eb;
            font-weight: 700;
            color: #111827;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.45rem 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .summary-row-total {
            border-bottom: 0;
            padding-top: 0.9rem;
            font-size: 1.25rem;
            font-weight: 700;
            color: #111827;
        }

        @media (max-width: 991.98px) {
            .order-title,
            .order-total-label {
                font-size: 1.45rem;
            }

            .section-title {
                font-size: 1.5rem;
            }

            .order-meta-line,
            .item-meta,
            .item-subheading,
            .item-extra-row,
            .item-extra-subtotal,
            .item-line-total,
            .summary-row {
                font-size: 1.05rem;
            }
        }
    </style>
@endsection
