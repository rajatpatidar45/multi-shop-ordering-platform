<?php

namespace App\Services;

use App\ApiId;
use App\Interfaces\OrderItemRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionValue;
use App\Models\Shop;
use App\Utils\AppSettingKeys;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Collection;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly OrderItemRepositoryInterface $orderItemRepository,
        private readonly OrderMailService $orderMailService
    ) {
    }

    public function createOrder(Shop $shop, array $payload): array
    {
        $createdOrderId = null;
        $shouldQueueOrderPlacedAfterCreate = false;

        $response = DB::transaction(function () use ($shop, $payload, &$createdOrderId, &$shouldQueueOrderPlacedAfterCreate) {
            $availablePaymentModes = $shop->paymentModes();
            $requestedPaymentMode = strtolower(trim((string) ($payload['payment_mode'] ?? '')));
            $paymentMode = $requestedPaymentMode !== '' ? $requestedPaymentMode : (
                in_array(AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL, $availablePaymentModes, true)
                    ? AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL
                    : $availablePaymentModes[0]
            );

            if (! in_array($paymentMode, $availablePaymentModes, true)) {
                throw new RuntimeException('De gekozen betaalmethode is niet ingeschakeld voor deze winkel.');
            }
            $pickupDate = isset($payload['pickup_date']) ? trim((string) $payload['pickup_date']) : null;
            $pickupTime = isset($payload['pickup_time']) ? trim((string) $payload['pickup_time']) : null;
            $pickupInfo = isset($payload['pickup_info']) ? trim((string) $payload['pickup_info']) : null;

            $pickupDate = $pickupDate === '' ? null : $pickupDate;
            $pickupTime = $pickupTime === '' ? null : $pickupTime;
            $pickupInfo = $pickupInfo === '' ? null : $pickupInfo;

            if (! $pickupInfo) {
                $pickupInfoParts = array_values(array_filter([$pickupDate, $pickupTime], fn ($value) => $value !== null && $value !== ''));
                $pickupInfo = count($pickupInfoParts) ? implode(' ', $pickupInfoParts) : null;
            }

            $order = $this->orderRepository->create([
                'shop_id' => $shop->id,
                'order_number' => $this->generateOrderNumber(),
                'customer_name' => $payload['customer_name'],
                'customer_email' => $payload['customer_email'],
                'customer_phone' => $payload['customer_phone'],
                'pickup_date' => $pickupDate,
                'pickup_time' => $pickupTime,
                'pickup_info' => $pickupInfo,
                'notes' => $payload['notes'] ?? $payload['remark'] ?? null,
                'total_price' => 0,
                'status' => 'pending',
                'payment_provider' => $paymentMode === AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE ? 'stripe' : null,
                'payment_status' => $paymentMode === AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE ? 'unpaid' : 'not_required',
            ]);

            $grandTotalCents = 0;

            foreach ($payload['items'] as $itemPayload) {
                $product = $this->resolveProduct($shop->id, $itemPayload['product_id']);
                $selectedOptions = $this->mapSelectedOptions($product, $itemPayload['options'] ?? []);
                $quantity = max((int) $itemPayload['quantity'], 1);
                $lineTotalCents = $this->calculateLineTotalInCents($product, $quantity, $selectedOptions);
                $lineTotal = $this->fromCents($lineTotalCents);

                $orderItem = $this->orderItemRepository->create($order, $product, [
                    'product_name_snapshot' => $product->name,
                    'base_price' => (float) $product->price,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ]);

                foreach ($selectedOptions as $option) {
                    $this->orderItemRepository->createOption($orderItem, $option);
                }

                $grandTotalCents += $lineTotalCents;
            }

            $order = $this->orderRepository->updateTotalPrice($order, $this->fromCents($grandTotalCents));
            $order->load('items.options');
            $stripeCheckoutUrl = null;
            $stripeSessionId = null;
            $stripePublishableKey = null;

            if ($paymentMode === AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE) {
                $stripeSecretKey = $shop->stripeSecretKey();
                if (! $stripeSecretKey) {
                    throw new RuntimeException('Stripe payment is enabled but Stripe Secret Key is missing for this shop.');
                }

                $checkoutSession = $this->createStripeCheckoutSession($shop, $order, $stripeSecretKey, $payload);
                $stripeCheckoutUrl = $checkoutSession['url'];
                $stripeSessionId = $checkoutSession['id'];
                $stripePublishableKey = $shop->stripePublishableKey();

                $order->update([
                    'payment_reference' => $stripeSessionId,
                    'payment_response' => $checkoutSession['raw_response'],
                ]);
            }

            $createdOrderId = (int) $order->id;
            $shouldQueueOrderPlacedAfterCreate = $paymentMode !== AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE;

            return $this->formatOrderResponse($order, $paymentMode, $stripeCheckoutUrl, $stripePublishableKey, $stripeSessionId);
        });

        if ($createdOrderId !== null && $shouldQueueOrderPlacedAfterCreate) {
            $this->orderMailService->queueOrderPlaced($createdOrderId);
        }

        return $response;
    }

    public function createCheckoutSessionForExistingOrder(Shop $shop, string $orderNumber, array $payload = []): array
    {
        if (! $shop->isStripePaymentEnabled()) {
            throw new RuntimeException('Stripe payment is not enabled for this shop.');
        }

        /** @var Order|null $order */
        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            throw new NotFoundHttpException('Order not found for this shop.');
        }

        if (strtolower((string) $order->payment_status) === 'paid') {
            return [
                'order_number' => $order->order_number,
                'payment_status' => 'paid',
                'checkout_url' => null,
                'checkout_session_id' => $order->payment_reference,
                'message' => 'Order is already paid.',
            ];
        }

        $stripeSecretKey = $shop->stripeSecretKey();
        if (! $stripeSecretKey) {
            throw new RuntimeException('Stripe Secret Key is missing for this shop.');
        }

        $checkoutSession = $this->createStripeCheckoutSession($shop, $order, $stripeSecretKey, $payload);

        $order->update([
            'payment_provider' => 'stripe',
            'payment_status' => 'unpaid',
            'payment_reference' => $checkoutSession['id'],
            'payment_response' => $checkoutSession['raw_response'],
            'paid_at' => null,
        ]);

        return [
            'order_number' => $order->order_number,
            'payment_status' => 'unpaid',
            'checkout_url' => $checkoutSession['url'],
            'checkout_session_id' => $checkoutSession['id'],
        ];
    }

    public function verifyStripeCheckoutSession(Shop $shop, string $checkoutSessionId): array
    {
        if (! $shop->isStripePaymentEnabled()) {
            throw new RuntimeException('Stripe payment is not enabled for this shop.');
        }

        $stripeSecretKey = $shop->stripeSecretKey();
        if (! $stripeSecretKey) {
            throw new RuntimeException('Stripe Secret Key is missing for this shop.');
        }

        $response = Http::withToken($stripeSecretKey)
            ->timeout(20)
            ->get('https://api.stripe.com/v1/checkout/sessions/' . urlencode($checkoutSessionId), [
                'expand' => ['payment_intent'],
            ]);

        if (! $response->successful()) {
            $errorMessage = (string) data_get($response->json(), 'error.message', '');
            throw new RuntimeException(
                $errorMessage !== ''
                    ? 'Stripe verification failed: ' . $errorMessage
                    : 'Unable to verify Stripe checkout session.'
            );
        }

        $session = $response->json();
        $orderNumber = (string) data_get($session, 'metadata.order_number', '');
        if ($orderNumber === '') {
            throw new RuntimeException('Stripe session metadata missing order number.');
        }

        /** @var Order|null $order */
        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            throw new NotFoundHttpException('Order not found for this Stripe session.');
        }

        $wasPaidBefore = strtolower((string) $order->payment_status) === 'paid';

        $stripePaymentStatus = strtolower((string) data_get($session, 'payment_status', ''));
        $stripeSessionStatus = strtolower((string) data_get($session, 'status', ''));

        $normalizedPaymentStatus = match (true) {
            $stripePaymentStatus === 'paid' => 'paid',
            $stripeSessionStatus === 'expired' => 'failed',
            default => 'unpaid',
        };

        $paidAt = $normalizedPaymentStatus === 'paid'
            ? ($order->paid_at ?: Carbon::now())
            : null;

        $order->update([
            'payment_provider' => 'stripe',
            'payment_status' => $normalizedPaymentStatus,
            'payment_reference' => $checkoutSessionId,
            'payment_response' => $session,
            'paid_at' => $paidAt,
        ]);

        if (! $wasPaidBefore && $normalizedPaymentStatus === 'paid') {
            $this->orderMailService->queueOrderPlaced((int) $order->id);
        }

        return [
            'order_number' => $order->order_number,
            'payment_status' => $order->payment_status,
            'is_paid' => $order->payment_status === 'paid',
            'stripe_payment_status' => $stripePaymentStatus,
            'stripe_session_status' => $stripeSessionStatus,
            'paid_at' => $order->paid_at?->toIso8601String(),
        ];
    }

    public function verifyStripeCheckoutSessionByOrderNumber(Shop $shop, string $orderNumber): array
    {
        /** @var Order|null $order */
        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            throw new NotFoundHttpException('Order not found for this shop.');
        }

        if (strtolower((string) $order->payment_provider) !== 'stripe') {
            throw new RuntimeException('This order is not a Stripe payment order.');
        }

        $checkoutSessionId = trim((string) $order->payment_reference);
        if ($checkoutSessionId === '') {
            throw new RuntimeException('Stripe checkout session id not found for this order.');
        }

        return $this->verifyStripeCheckoutSession($shop, $checkoutSessionId);
    }

    public function markStripeOrderCancelled(Shop $shop, string $orderNumber): array
    {
        /** @var Order|null $order */
        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            throw new NotFoundHttpException('Order not found for this shop.');
        }

        if (strtolower((string) $order->payment_status) === 'paid') {
            return [
                'order_number' => $order->order_number,
                'payment_status' => $order->payment_status,
                'is_paid' => true,
                'message' => 'Order is already paid.',
            ];
        }

        if (strtolower((string) $order->payment_provider) !== 'stripe') {
            throw new RuntimeException('This order is not a Stripe payment order.');
        }

        $paymentResponse = is_array($order->payment_response) ? $order->payment_response : [];
        $wasCheckoutCancelled = (bool) data_get($paymentResponse, 'checkout_cancelled', false);
        $previousStatus = strtolower((string) $order->status);
        $nextStatus = 'cancelled';

        $paymentResponse['checkout_cancelled_at'] = Carbon::now()->toIso8601String();
        $paymentResponse['checkout_cancelled'] = true;

        $order->update([
            'status' => $nextStatus,
            'payment_status' => 'failed',
            'payment_response' => $paymentResponse,
            'paid_at' => null,
        ]);

        if (! $wasCheckoutCancelled || $previousStatus !== $nextStatus) {
            $this->orderMailService->queueOrderStatusUpdated(
                (int) $order->id,
                $previousStatus,
                $nextStatus
            );
        }

        return [
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'is_paid' => false,
        ];
    }

    private function resolveProduct(int $shopId, string|int $encryptedProductId): Product
    {
        $productId = $this->decryptId($encryptedProductId, 'Invalid product id.');

        $product = Product::query()
            ->with(['optionGroups.values'])
            ->where('shop_id', $shopId)
            ->find($productId);

        if (! $product || ! $product->is_active) {
            throw new RuntimeException('One or more products are invalid for this shop.');
        }

        return $product;
    }

    private function mapSelectedOptions(Product $product, array $requestedOptions): array
    {
        /** @var Collection<int, ProductOptionGroup> $groupMap */
        $groupMap = $product->optionGroups->keyBy('id');
        $preparedOptions = [];
        $groupSelections = [];

        foreach ($requestedOptions as $requestedOption) {
            $groupId = $this->decryptId($requestedOption['option_group_id'] ?? null, 'Invalid option group id.');
            /** @var ProductOptionGroup|null $group */
            $group = $groupMap->get($groupId);

            if (! $group) {
                throw new RuntimeException('Selected option group does not belong to the product.');
            }

            $groupSelections[$groupId][] = [
                'option' => $requestedOption,
            ];
        }

        foreach ($groupMap as $groupId => $group) {
            $entries = $groupSelections[$groupId] ?? [];
            $type = strtolower((string) $group->type);
            $isSingleSelectType = in_array($type, ['radio', 'dropdown', 'text'], true);

            if ((bool) $group->is_required && count($entries) === 0) {
                throw new RuntimeException("Required option group '{$group->name}' is missing.");
            }

            if ($isSingleSelectType && count($entries) > 1) {
                throw new RuntimeException("Option group '{$group->name}' allows only one selection.");
            }

            $seenValueIds = [];

            foreach ($entries as $entry) {
                $requestedOption = $entry['option'];
                $valueName = null;
                $textValue = isset($requestedOption['text_value']) ? trim((string) $requestedOption['text_value']) : null;
                $priceImpact = 0.0;

                if ($type === 'text') {
                    if ((bool) $group->is_required && $textValue === '') {
                        throw new RuntimeException("Required text input for option group '{$group->name}' is missing.");
                    }
                } else {
                    if (empty($requestedOption['option_value_id'])) {
                        throw new RuntimeException("Option value is required for '{$group->name}'.");
                    }

                    $valueId = $this->decryptId($requestedOption['option_value_id'], 'Invalid option value id.');
                    /** @var ProductOptionValue|null $value */
                    $value = $group->values->firstWhere('id', $valueId);

                    if (! $value) {
                        throw new RuntimeException('Selected option value does not belong to the option group.');
                    }

                    if (isset($seenValueIds[$valueId])) {
                        // Avoid double-charging on accidental duplicate payload entries.
                        continue;
                    }

                    $seenValueIds[$valueId] = true;
                    $valueName = $value->name;
                    $priceImpact = (float) $value->price_impact;
                }

                $preparedOptions[] = [
                    'option_group_name_snapshot' => $group->name,
                    'option_value_name_snapshot' => $valueName,
                    'text_value' => $textValue,
                    'price_impact' => round($priceImpact, 2),
                ];
            }
        }

        return $preparedOptions;
    }

    private function calculateLineTotalInCents(Product $product, int $quantity, array $selectedOptions): int
    {
        $optionsTotalCents = array_sum(array_map(
            fn (array $option): int => $this->toCents($option['price_impact'] ?? 0),
            $selectedOptions
        ));

        $unitTotalCents = $this->toCents($product->price) + $optionsTotalCents;

        return $unitTotalCents * max($quantity, 1);
    }

    private function formatOrderResponse(
        Order $order,
        string $paymentMode,
        ?string $stripeCheckoutUrl = null,
        ?string $stripePublishableKey = null,
        ?string $stripeSessionId = null
    ): array
    {
        return [
            'order_number' => $order->order_number,
            'payment_mode' => $paymentMode,
            'payment_required' => $paymentMode === AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE,
            'payment_status' => $order->payment_status,
            'checkout_session_id' => $stripeSessionId,
            'checkout_url' => $stripeCheckoutUrl,
            'stripe_publishable_key' => $stripePublishableKey,
        ];
    }

    private function createStripeCheckoutSession(Shop $shop, Order $order, string $stripeSecretKey, array $payload): array
    {
        $amountInCents = $this->toCents($order->total_price);
        if ($amountInCents <= 0) {
            throw new RuntimeException('Order total must be greater than 0 for Stripe payment.');
        }

        $baseUrl = rtrim((string) config('app.url'), '/');
        $defaultSuccessUrl = $baseUrl . '/?payment=success&order=' . urlencode((string) $order->order_number);
        $defaultCancelUrl = $baseUrl . '/?payment=cancel&order=' . urlencode((string) $order->order_number);

        $requestedSuccessUrl = isset($payload['success_url']) && is_string($payload['success_url']) && trim($payload['success_url']) !== ''
            ? trim($payload['success_url'])
            : null;
        $requestedCancelUrl = isset($payload['cancel_url']) && is_string($payload['cancel_url']) && trim($payload['cancel_url']) !== ''
            ? trim($payload['cancel_url'])
            : null;

        $successUrl = $this->prepareStripeRedirectUrl(
            $requestedSuccessUrl ?? $defaultSuccessUrl,
            'success',
            $order->order_number
        );
        $cancelUrl = $this->prepareStripeRedirectUrl(
            $requestedCancelUrl ?? $defaultCancelUrl,
            'cancel',
            $order->order_number
        );

        $checkoutPayload = [
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'customer_email' => (string) $order->customer_email,
            'line_items[0][price_data][currency]' => 'eur',
            'line_items[0][price_data][product_data][name]' => 'Order ' . $order->order_number,
            'line_items[0][price_data][unit_amount]' => $amountInCents,
            'line_items[0][quantity]' => 1,
            'metadata[order_id]' => (string) $order->id,
            'metadata[order_number]' => (string) $order->order_number,
            'metadata[shop_id]' => (string) $shop->id,
        ];
        $brandingPayload = $this->buildStripeBrandingPayload($shop, $payload);

        $response = $this->sendStripeCheckoutSessionRequest(
            $stripeSecretKey,
            array_merge($checkoutPayload, $brandingPayload)
        );

        // Backward-compatible fallback for Stripe accounts/API versions that do not support branding_settings.
        if (! $response->successful() && $brandingPayload !== []) {
            $errorMessage = strtolower((string) data_get($response->json(), 'error.message', ''));
            if (str_contains($errorMessage, 'branding_settings')) {
                $response = $this->sendStripeCheckoutSessionRequest($stripeSecretKey, $checkoutPayload);
            }
        }

        if (! $response->successful()) {
            $errorMessage = (string) data_get($response->json(), 'error.message', '');
            throw new RuntimeException(
                $errorMessage !== ''
                    ? 'Stripe checkout failed: ' . $errorMessage
                    : 'Stripe checkout failed. Please verify Stripe API key and configuration.'
            );
        }

        $checkoutUrl = (string) data_get($response->json(), 'url', '');
        $checkoutSessionId = (string) data_get($response->json(), 'id', '');
        if ($checkoutUrl === '') {
            throw new RuntimeException('Stripe checkout URL not returned.');
        }
        if ($checkoutSessionId === '') {
            throw new RuntimeException('Stripe checkout session id not returned.');
        }

        return [
            'id' => $checkoutSessionId,
            'url' => $checkoutUrl,
            'raw_response' => $response->json(),
        ];
    }

    private function sendStripeCheckoutSessionRequest(string $stripeSecretKey, array $payload)
    {
        return Http::asForm()
            ->withToken($stripeSecretKey)
            ->timeout(20)
            ->post('https://api.stripe.com/v1/checkout/sessions', $payload);
    }

    private function buildStripeBrandingPayload(Shop $shop, array $payload): array
    {
        $backgroundColor = $this->normalizeHexColor(
            $payload['stripe_background_color'] ?? null,
            $shop->stripeBackgroundColor()
        );
        $buttonColor = $this->normalizeHexColor(
            $payload['stripe_button_color'] ?? null,
            $shop->stripeButtonColor()
        );
        $displayName = trim((string) ($payload['stripe_display_name'] ?? $shop->stripeDisplayName()));
        $iconUrl = $shop->stripeIconUrl();
        $logoUrl = $shop->stripeLogoUrl();
        $preferLogo = $shop->stripePreferLogoOverIcon();

        if ($displayName === '') {
            $displayName = (string) $shop->name;
        }

        $brandingPayload = [
            'branding_settings[background_color]' => $backgroundColor,
            'branding_settings[button_color]' => $buttonColor,
            'branding_settings[border_style]' => 'rounded',
            'branding_settings[display_name]' => $displayName,
        ];

        $selectedImageType = null;
        $selectedImageUrl = null;

        if ($preferLogo && $logoUrl) {
            $selectedImageType = 'logo';
            $selectedImageUrl = $logoUrl;
        } elseif (! $preferLogo && $iconUrl) {
            $selectedImageType = 'icon';
            $selectedImageUrl = $iconUrl;
        } elseif ($logoUrl) {
            $selectedImageType = 'logo';
            $selectedImageUrl = $logoUrl;
        } elseif ($iconUrl) {
            $selectedImageType = 'icon';
            $selectedImageUrl = $iconUrl;
        }

        if ($selectedImageType && $selectedImageUrl) {
            $brandingPayload["branding_settings[{$selectedImageType}][type]"] = 'url';
            $brandingPayload["branding_settings[{$selectedImageType}][url]"] = $selectedImageUrl;
        }

        return $brandingPayload;
    }

    private function normalizeHexColor(mixed $value, string $fallback): string
    {
        $color = strtoupper(trim((string) $value));
        if ($color === '' || ! preg_match('/^#[0-9A-F]{6}$/', $color)) {
            return $fallback;
        }

        return $color;
    }

    private function prepareStripeRedirectUrl(string $url, string $paymentState, string $orderNumber): string
    {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return $url;
        }

        $query = [];
        parse_str((string) ($parts['query'] ?? ''), $query);

        if (! isset($query['payment']) || $query['payment'] === '') {
            $query['payment'] = $paymentState;
        }
        if (! isset($query['order']) || $query['order'] === '') {
            $query['order'] = $orderNumber;
        }

        $rebuiltUrl = $parts['scheme'] . '://';
        if (! empty($parts['user'])) {
            $rebuiltUrl .= $parts['user'];
            if (! empty($parts['pass'])) {
                $rebuiltUrl .= ':' . $parts['pass'];
            }
            $rebuiltUrl .= '@';
        }

        $rebuiltUrl .= $parts['host'];
        if (! empty($parts['port'])) {
            $rebuiltUrl .= ':' . $parts['port'];
        }

        $rebuiltUrl .= $parts['path'] ?? '/';

        $queryString = http_build_query($query);
        if ($queryString !== '') {
            $rebuiltUrl .= '?' . $queryString;
        }

        if (! empty($parts['fragment'])) {
            $rebuiltUrl .= '#' . $parts['fragment'];
        }

        return $rebuiltUrl;
    }

    private function decryptId(string|int|null $value, string $message): int
    {
        return ApiId::decode($value, $message);
    }

    private function toCents(float|int|string|null $amount): int
    {
        return (int) round(((float) ($amount ?? 0)) * 100);
    }

    private function fromCents(int $amountInCents): float
    {
        return round($amountInCents / 100, 2);
    }

    private function generateOrderNumber(): string
    {
        do {
            $orderNumber = strtoupper(uniqid('ORD_'));
        } while (Order::query()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }
}
