@extends('admin.layout.app')

@section('content')
    @php
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $backRoute = $currentShop ? route('admin.shop.order.index', $shopRouteValue) : route('order.index');
        $formatCurrency = static fn ($amount) => '€ ' . number_format((float) $amount, 2, ',', '.');
        $hasPositivePrice = static fn ($amount) => (float) $amount > 0;
        $status = strtolower((string) $order->status);
        $statusTone = match ($status) {
            'pending', 'confirmed', 'ready' => 'warning',
            'completed' => 'success',
            'cancelled' => 'danger',
            default => 'primary',
        };
        $paymentProvider = strtolower(trim((string) $order->payment_provider));
        $isStripePayment = $paymentProvider === 'stripe';
        $paymentStatus = strtolower(trim((string) $order->payment_status));
        $paymentStatusLabel = match ($paymentStatus) {
            'paid' => 'Paid',
            'unpaid' => 'Unpaid',
            'failed' => 'Failed',
            'not_required', '' => 'Not required',
            default => ucfirst($paymentStatus),
        };
        $paymentStatusTone = match ($paymentStatus) {
            'paid' => 'success',
            'unpaid' => 'warning',
            'failed' => 'danger',
            default => 'primary',
        };
        $stripeSessionId = (string) ($order->payment_reference ?: data_get($order->payment_response, 'id', ' '));
        if ($stripeSessionId === '') {
            $stripeSessionId = ' ';
        }
        $stripePaymentIntent = (string) (data_get($order->payment_response, 'payment_intent.id')
            ?: data_get($order->payment_response, 'payment_intent')
            ?: ' ');
        $stripeSessionStatus = (string) (data_get($order->payment_response, 'status') ?: ' ');
        $stripePaymentStatus = (string) (data_get($order->payment_response, 'payment_status') ?: ' ');
        $paidAtLabel = $order->paid_at?->format('d M Y - h:i A') ?: ' ';
        $truncateHalf = static function (string $value): string {
            if ($value === ' ' || $value === '') {
                return ' ';
            }

            $length = strlen($value);
            if ($length <= 20) {
                return $value;
            }

            $halfLength = (int) ceil($length / 2);
            return substr($value, 0, $halfLength) . '...';
        };
        $stripeSessionIdDisplay = $truncateHalf($stripeSessionId);
        $stripePaymentIntentDisplay = $truncateHalf($stripePaymentIntent);
        $pickupDateTime = $order->pickup_info ?: 'Pickup info not provided';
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
            <div class="d-flex pl-2 pr-2 justify-content-end">
                <a href="{{ $backRoute }}" class="btn btn-back">Back to Orders List</a>
            </div>
            <div class="order-page-wrap">
                <div class="order-card order-card--header mb-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-start">
                        <div>
                            <div class="d-flex flex-wrap align-items-center mb-2">
                                <h2 class="order-headline mb-0 mr-2">Order #{{ $order->order_number }}</h2>
                                <span class="status-pill status-pill--{{ $statusTone }}">{{ ucfirst($order->status) }}</span>
                            </div>

                            <div class="order-meta-row">
                                <i class="fas fa-map-marker-alt order-meta-icon"></i>
                                <span>{{ $order->shop?->name ?: ' ' }}</span>
                            </div>
                            <div class="order-meta-row">
                                <i class="far fa-clock order-meta-icon"></i>
                                <span>{{ $order->created_at?->format('d M Y - h:i A') ?: ' ' }}</span>
                            </div>
                        </div>

                        @if($hasPositivePrice($order->total_price))
                            <div class="order-header-right mt-2 mt-lg-0">
                                <div class="order-grand-total">Total: {{ $formatCurrency($order->total_price) }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-5">
                        <div class="order-card mb-3">
                            <h3 class="order-section-title">Customer</h3>
                            <p class="mb-1 font-weight-bold text-dark">{{ $order->customer_name ?: ' ' }}</p>
                            <p class="mb-1 text-muted">{{ $order->customer_email ?: ' ' }}</p>
                            <p class="mb-0 text-muted">{{ $order->customer_phone ?: ' ' }}</p>
                        </div>

                        <div class="order-card mb-3">
                            <h3 class="order-section-title">Order Items</h3>

                            @forelse($order->items as $item)
                                @php
                                    $quantity = (int) $item->quantity;
                                    $basePrice = (float) $item->base_price;
                                    $extrasPerItem = (float) $item->options->sum('price_impact');
                                @endphp

                                <div class="item-card {{ $loop->last ? 'mb-0' : '' }}">
                                    <h4 class="item-title mb-2">{{ $item->product_name_snapshot }}</h4>
                                    @if($hasPositivePrice($basePrice))
                                        <div class="item-text-line">Base price: {{ $formatCurrency($basePrice) }}</div>
                                    @endif
                                    <div class="item-text-line">Quantity: {{ $quantity }}</div>
                                    <div class="item-text-line">Type: {{ $item->is_rental ? 'Rent' : 'Sale' }}</div>
                                    @if($item->is_rental)
                                        <div class="item-text-line">
                                            Rental period:
                                            {{ $item->rent_start_date?->format('d M Y') ?: ' ' }}
                                            -
                                            {{ $item->rent_end_date?->format('d M Y') ?: ' ' }}
                                        </div>
                                    @endif

                                    <div class="item-subheading mt-2">Extras:</div>
                                    @forelse($item->options as $option)
                                        <div class="item-extra-row">
                                            <div class="item-extra-name">
                                                <span class="item-plus">+</span>
                                                {{ $option->option_value_name_snapshot ?: ($option->text_value ?: ' ') }}
                                            </div>
                                            @if($hasPositivePrice($option->price_impact))
                                                <strong class="item-extra-price">{{ $formatCurrency($option->price_impact) }}</strong>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="item-extra-line text-muted">No extras selected</div>
                                    @endforelse

                                    @if($hasPositivePrice($extrasPerItem))
                                        <div class="item-divider"></div>
                                        <div class="summary-row item-extra-subtotal-row">
                                            <span>Extras subtotal (per item): {{ $formatCurrency($extrasPerItem) }}</span>
                                            <strong>{{ $formatCurrency($extrasPerItem) }}</strong>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-muted mb-0">No items found for this order.</p>
                            @endforelse
                        </div>

                        <div class="order-card mb-3">
                            <h3 class="order-section-title">Payment</h3>
                            <div class="summary-row mb-2">
                                <span>Order type</span>
                                <strong>{{ $isStripePayment ? 'Online' : 'Offline' }}</strong>
                            </div>
                            <div class="summary-row">
                                <span>Payment status</span>
                                <span class="status-pill status-pill--{{ $paymentStatusTone }}">{{ $paymentStatusLabel }}</span>
                            </div>

                            @if($isStripePayment)
                                <hr class="order-sep">
                                <h4 class="item-subheading mb-2">Stripe Details</h4>
                                <div class="summary-row summary-row-stripe mb-2">
                                    <span>Checkout session</span>
                                    <div class="stripe-value-wrap">
                                        <strong class="stripe-value-text" title="{{ $stripeSessionId }}">{{ $stripeSessionIdDisplay }}</strong>
                                        @if($stripeSessionId !== ' ')
                                            <button type="button" class="btn btn-outline-secondary stripe-copy-btn" data-copy-value="{{ $stripeSessionId }}">Copy</button>
                                        @endif
                                    </div>
                                </div>
                                <div class="summary-row summary-row-stripe mb-2">
                                    <span>Payment intent</span>
                                    <div class="stripe-value-wrap">
                                        <strong class="stripe-value-text" title="{{ $stripePaymentIntent }}">{{ $stripePaymentIntentDisplay }}</strong>
                                        @if($stripePaymentIntent !== ' ')
                                            <button type="button" class="btn btn-outline-secondary stripe-copy-btn" data-copy-value="{{ $stripePaymentIntent }}">Copy</button>
                                        @endif
                                    </div>
                                </div>
                                <div class="summary-row summary-row-stripe mb-2">
                                    <span>Session status</span>
                                    <strong>{{ strtoupper($stripeSessionStatus) }}</strong>
                                </div>
                                <div class="summary-row summary-row-stripe mb-2">
                                    <span>Stripe payment status</span>
                                    <strong>{{ strtoupper($stripePaymentStatus) }}</strong>
                                </div>
                                <div class="summary-row summary-row-stripe mb-0">
                                    <span>Paid at</span>
                                    <strong>{{ $paidAtLabel }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="order-card mb-3">
                            <h3 class="order-section-title">Pickup</h3>
                            <div class="order-meta-row mb-1">
                                <i class="far fa-calendar-alt order-meta-icon"></i>
                                <span>{{ $pickupDateTime }}</span>
                            </div>
                            @if($pickupLocation)
                                <div class="order-meta-row">
                                    <i class="fas fa-map-marker-alt order-meta-icon"></i>
                                    <span>{{ $pickupLocation }}</span>
                                </div>
                            @endif

                            <hr class="order-sep">

                            <h4 class="item-subheading mb-2">Note</h4>
                            <p class="mb-0 text-muted">{{ $order->notes ?: 'No note added' }}</p>
                        </div>

                        <div class="order-card mb-3">
                            <h3 class="order-summary-title">Order Summary</h3>
                            @forelse($order->items as $item)
                                @php
                                    $quantity = (int) $item->quantity;
                                    $basePrice = (float) $item->base_price;
                                    $baseLineTotal = $basePrice * $quantity;
                                    $extrasPerItem = (float) $item->options->sum('price_impact');
                                    $extrasLineTotal = $extrasPerItem * $quantity;
                                    $itemLineTotal = $baseLineTotal + $extrasLineTotal;
                                @endphp

                                <div class="order-summary-item {{ $loop->last ? 'order-summary-item-last' : '' }}">
                                    <div class="order-summary-item-head">
                                        <h4 class="order-summary-item-name">{{ $item->product_name_snapshot }}</h4>
                                        <span class="order-summary-item-qty">Qty: {{ $quantity }}</span>
                                    </div>

                                    <div class="order-summary-row">
                                        <span>Type</span>
                                        <strong class="status-pill status-pill--success">{{ $item->is_rental ? 'Rent' : 'Sale' }}</strong>
                                    </div>

                                    @if($item->is_rental)
                                        <div class="order-summary-row">
                                            <span>Rental period</span>
                                            <strong>
                                                {{ $item->rent_start_date?->format('d M Y') ?: ' ' }}
                                                -
                                                {{ $item->rent_end_date?->format('d M Y') ?: ' ' }}
                                            </strong>
                                        </div>
                                    @endif

                                    @if($hasPositivePrice($basePrice))
                                        <div class="order-summary-row">
                                            <span>Base price</span>
                                            <strong>{{ $formatCurrency($basePrice) }}</strong>
                                        </div>
                                    @endif

                                    @foreach($item->options as $option)
                                        <div class="order-summary-row order-summary-row-extra">
                                            <span><span class="item-plus">+</span>{{ $option->option_value_name_snapshot ?: ($option->text_value ?: ' ') }}</span>
                                            @if($hasPositivePrice($option->price_impact))
                                                <strong>{{ $formatCurrency($option->price_impact) }}</strong>
                                            @endif
                                        </div>
                                    @endforeach

                                    @if($hasPositivePrice($extrasPerItem))
                                        <div class="order-summary-row order-summary-row-emphasis">
                                            <span>Extras per item</span>
                                            <strong>{{ $formatCurrency($extrasPerItem) }}</strong>
                                        </div>
                                    @endif

                                    @if($hasPositivePrice($baseLineTotal) || $hasPositivePrice($extrasLineTotal) || $hasPositivePrice($itemLineTotal))
                                        <div class="order-sep"></div>

                                        <div class="order-summary-calc-box">
                                            @if($hasPositivePrice($baseLineTotal))
                                                <div class="order-summary-row">
                                                    <span>Base total ({{ $quantity }} x {{ $formatCurrency($basePrice) }})</span>
                                                    <strong>{{ $formatCurrency($baseLineTotal) }}</strong>
                                                </div>
                                            @endif
                                            @if($hasPositivePrice($extrasLineTotal))
                                                <div class="order-summary-row">
                                                    <span>Extras total ({{ $quantity }} x {{ $formatCurrency($extrasPerItem) }})</span>
                                                    <strong>{{ $formatCurrency($extrasLineTotal) }}</strong>
                                                </div>
                                            @endif
                                            @if($hasPositivePrice($itemLineTotal))
                                                <div class="order-summary-row order-summary-row-emphasis">
                                                    <span>Item total</span>
                                                    <strong>{{ $formatCurrency($itemLineTotal) }}</strong>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-muted mb-0">No items found for this order.</p>
                            @endforelse

                            @php
                                $itemLineTotals = $order->items->map(function ($item) {
                                    $quantity = (int) $item->quantity;
                                    $baseLineTotal = ((float) $item->base_price) * $quantity;
                                    $extrasLineTotal = ((float) $item->options->sum('price_impact')) * $quantity;
                                    return $baseLineTotal + $extrasLineTotal;
                                });
                                $itemTotalsFormula = $itemLineTotals
                                    ->map(fn ($amount) => $formatCurrency($amount))
                                    ->implode(' + ');
                                $calculatedGrandTotal = (float) $itemLineTotals->sum();
                            @endphp

                            <div class="order-sep"></div>

                            @if($hasPositivePrice($calculatedGrandTotal))
                                <div class="order-summary-formula">
                                    <span>{{ $itemTotalsFormula }}</span>
                                </div>

                                <div class="order-summary-total">
                                    <span>Total</span>
                                    <strong>{{ $formatCurrency($calculatedGrandTotal) }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <style>
        .order-page-wrap {
            padding: 0.35rem;
        }

        .order-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 22px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .order-headline {
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 7px;
            font-size: 0.95rem;
            font-weight: 600;
            padding: 0.45rem 0.75rem;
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

        .order-grand-total {
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
        }

        .order-header-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-back {
            border: 1px solid #d1d5db;
            background: #f8fafc;
            color: #6b7280;
            font-size: 0.95rem;
            padding: 0.3rem 0.7rem;
            font-style: italic;
            line-height: 1.15;
        }

        .order-meta-row {
            display: flex;
            align-items: center;
            gap: 2px;
            color: #4b5563;
            font-size: 1.1rem;
            margin-bottom: 0.35rem;
        }

        .order-meta-icon {
            width: 18px;
            text-align: center;
            flex-shrink: 0;
            margin-right: 8px;
        }

        .order-section-title {
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0.95rem;
        }

        .item-card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            background: #fcfcfd;
            padding: 14px;
            margin-bottom: 12px;
        }

        .item-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #111827;
        }

        .item-text-line,
        .item-subheading,
        .item-extra-line,
        .summary-row,
        .summary-extra-line,
        .item-total-line {
            font-size: 1.05rem;
            color: #374151;
        }

        .item-subheading {
            font-weight: 700;
            color: #111827;
        }

        .item-extra-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 8px;
            color: #1f2937;
            font-size: 1.05rem;
        }

        .item-extra-name {
            display: flex;
            align-items: flex-start;
            gap: 0.25rem;
            padding-right: 8px;
        }

        .item-extra-price {
            white-space: nowrap;
        }

        .item-extra-subtotal-row {
            margin-top: 2px;
        }

        .item-plus {
            color: #2563eb;
            font-weight: 700;
            margin-right: 0.35rem;
        }

        .item-divider,
        .order-sep {
            border-top: 1px solid #e5e7eb;
            margin: 10px 0;
        }

        .item-total-line {
            font-weight: 700;
            color: #0f172a;
            font-size: 1.1rem;
        }

        .summary-item {
            margin-bottom: 14px;
        }

        .summary-item-last {
            margin-bottom: 0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .summary-row-stripe {
            display: grid;
            grid-template-columns: minmax(120px, 38%) minmax(0, 1fr);
            align-items: flex-start;
            column-gap: 12px;
        }

        .summary-row-stripe strong {
            text-align: right;
            min-width: 0;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.3;
        }

        .stripe-value-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            min-width: 0;
            max-width: 100%;
            width: 100%;
            flex-wrap: nowrap;
            overflow: hidden;
        }

        .stripe-value-text {
            display: inline-block;
            flex: 1 1 auto;
            min-width: 0;
            text-align: right;
            white-space: nowrap !important;
            overflow: hidden;
            text-overflow: ellipsis;
            word-break: normal !important;
            overflow-wrap: normal !important;
        }

        .stripe-copy-btn {
            font-size: 0.76rem;
            line-height: 1;
            padding: 0.28rem 0.5rem;
            border-radius: 6px;
            white-space: nowrap;
            min-width: 56px;
        }

        .stripe-copy-btn--copied {
            border-color: #16a34a;
            color: #166534;
        }

        .summary-row-head {
            margin-bottom: 10px;
            font-weight: 700;
            color: #0f172a;
        }

        .summary-extra-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }

        .summary-row-total {
            font-weight: 700;
            color: #0f172a;
            font-size: 1.1rem;
        }

        .order-summary-title {
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0.95rem;
            line-height: 1.2;
        }

        .order-summary-item {
            margin-bottom: 1.1rem;
        }

        .order-summary-item-last {
            margin-bottom: 0;
        }

        .order-summary-item-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            margin-bottom: 0.9rem;
        }

        .order-summary-item-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            line-height: 1.25;
        }

        .order-summary-item-qty {
            color: #64748b;
            font-size: 1.05rem;
            font-weight: 500;
            white-space: nowrap;
        }

        .order-summary-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            font-size: 1.05rem;
            color: #1f2937;
            margin-bottom: 0.4rem;
            line-height: 1.35;
        }

        .order-summary-row strong {
            color: #0f172a;
            font-weight: 700;
            white-space: nowrap;
        }

        .order-summary-row-extra .item-plus {
            margin-right: 0.45rem;
        }

        .order-summary-row-emphasis {
            font-weight: 700;
            color: #0f172a;
            margin-top: 0.25rem;
            margin-bottom: 0;
        }

        .order-summary-calc-box {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #f8fafc;
            padding: 10px 12px 4px;
            margin-top: 0.5rem;
        }

        .order-summary-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-size: 1.75rem;
            font-weight: 700;
            color: #0f172a;
        }

        .order-summary-formula {
            text-align: right;
            margin-bottom: 0.5rem;
            color: #475569;
            font-size: 1.05rem;
            font-weight: 500;
        }

        .order-summary-total strong {
            white-space: nowrap;
        }

        @media (max-width: 991.98px) {
            .order-headline,
            .order-grand-total,
            .order-section-title {
                font-size: 1.45rem;
            }

            .order-summary-title {
                font-size: 1.5rem;
            }

            .order-summary-item-name {
                font-size: 1.25rem;
            }

            .order-summary-item-qty {
                font-size: 1rem;
            }

            .order-summary-row {
                font-size: 1rem;
            }

            .order-summary-total {
                font-size: 1.4rem;
            }

            .order-header-right {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
            }

            .order-meta-row,
            .item-text-line,
            .item-subheading,
            .item-extra-line,
            .summary-row,
            .summary-extra-line,
            .item-total-line {
                font-size: 1rem;
            }
        }
    </style>
    <script>
        document.addEventListener('click', function (event) {
            const copyButton = event.target.closest('.stripe-copy-btn');
            if (!copyButton) {
                return;
            }

            const value = copyButton.getAttribute('data-copy-value') || '';
            if (!value.trim()) {
                return;
            }

            const originalText = copyButton.textContent;

            const setButtonState = function (text, isSuccess) {
                copyButton.textContent = text;
                copyButton.classList.toggle('stripe-copy-btn--copied', isSuccess);
                setTimeout(function () {
                    copyButton.textContent = originalText;
                    copyButton.classList.remove('stripe-copy-btn--copied');
                }, 1200);
            };

            const fallbackCopy = function (text) {
                const textArea = document.createElement('textarea');
                textArea.value = text;
                textArea.style.position = 'fixed';
                textArea.style.opacity = '0';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();

                let copied = false;
                try {
                    copied = document.execCommand('copy');
                } catch (error) {
                    copied = false;
                }

                document.body.removeChild(textArea);
                return copied;
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(value)
                    .then(function () {
                        setButtonState('Copied', true);
                    })
                    .catch(function () {
                        const copied = fallbackCopy(value);
                        setButtonState(copied ? 'Copied' : 'Failed', copied);
                    });
                return;
            }

            const copied = fallbackCopy(value);
            setButtonState(copied ? 'Copied' : 'Failed', copied);
        });
    </script>
@endsection
