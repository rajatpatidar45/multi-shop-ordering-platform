<?php

namespace App\Services;

use App\ApiId;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Interfaces\OrderItemRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionValue;
use App\Models\Shop;
use App\Utils\AppSettingKeys;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly OrderItemRepositoryInterface $orderItemRepository,
        private readonly OrderMailService $orderMailService,
        private readonly AbuseUserEmailService $abuseUserEmailService,
        private readonly OrderEmailVerificationService $orderEmailVerificationService
    ) {
    }

    public function createOrder(Shop $shop, array $payload): array
    {
        $idempotencySeconds = $this->orderCreateIdempotencySeconds();
        if ($idempotencySeconds <= 0) {
            return $this->createOrderInternal($shop, $payload);
        }

        $fingerprint = $this->orderCreateFingerprint($shop, $payload);
        $responseCacheKey = $this->orderCreateResponseCacheKey($fingerprint);
        $cachedResponse = Cache::get($responseCacheKey);
        if (is_array($cachedResponse)) {
            return $cachedResponse;
        }

        try {
            $lock = Cache::lock(
                $this->orderCreateLockCacheKey($fingerprint),
                max($idempotencySeconds, 10)
            );
        } catch (\BadMethodCallException) {
            return $this->createOrderInternal($shop, $payload);
        }

        try {
            $lock->block(min(10, max(1, $idempotencySeconds)));

            $cachedResponse = Cache::get($responseCacheKey);
            if (is_array($cachedResponse)) {
                return $cachedResponse;
            }

            $response = $this->createOrderInternal($shop, $payload);
            Cache::put($responseCacheKey, $response, now()->addSeconds($idempotencySeconds));

            return $response;
        } catch (LockTimeoutException) {
            $cachedResponse = Cache::get($responseCacheKey);
            if (is_array($cachedResponse)) {
                return $cachedResponse;
            }
            Log::channel('order')->warning('Order creation request is blocked due to another request with the same payload being processed.', [
                'shop_id' => $shop->id,
                'payload_fingerprint' => $fingerprint,
                'email' => $payload['customer_email'] ?? null,
            ]);
            throw new RuntimeException('Een andere bestelling met dezelfde gegevens wordt momenteel verwerkt. Probeer het over een paar seconden opnieuw.');
        } finally {
            optional($lock)->release();
        }
    }

    private function createOrderInternal(Shop $shop, array $payload): array
    {
        $createdOrderId = null;
        $shouldQueueOrderPlacedAfterCreate = false;
        $nonStripeOrderEmail = null;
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

        $emailVerification = $this->orderEmailVerificationService->verifyForOrder(
            $shop,
            (string) ($payload['customer_email'] ?? ''),
            $paymentMode
        );
        $payload['customer_email'] = $emailVerification['normalized_email'];
        $isMailVerifiedFailed = (bool) $emailVerification['is_mail_verified_failed'];

        $this->abuseUserEmailService->assertEmailAllowedForOrder(
            $shop,
            (string) $payload['customer_email'],
            $paymentMode
        );

        $response = DB::transaction(function () use (
            $shop,
            $payload,
            $paymentMode,
            $isMailVerifiedFailed,
            &$createdOrderId,
            &$shouldQueueOrderPlacedAfterCreate,
            &$nonStripeOrderEmail
        ) {

            $pickupDate = isset($payload['pickup_date']) ? trim((string) $payload['pickup_date']) : null;
            $pickupTime = isset($payload['pickup_time']) ? trim((string) $payload['pickup_time']) : null;
            $pickupInfo = isset($payload['pickup_info']) ? trim((string) $payload['pickup_info']) : null;
            $rentStartDate = isset($payload['rent_start_date']) ? trim((string) $payload['rent_start_date']) : null;
            $rentEndDate = isset($payload['rent_end_date']) ? trim((string) $payload['rent_end_date']) : null;

            $pickupDate = $pickupDate === '' ? null : $pickupDate;
            $pickupTime = $pickupTime === '' ? null : $pickupTime;
            $pickupInfo = $pickupInfo === '' ? null : $pickupInfo;
            $rentStartDate = $rentStartDate === '' ? null : $rentStartDate;
            $rentEndDate = $rentEndDate === '' ? null : $rentEndDate;
            $normalizedRentPeriod = $this->normalizeRentalPeriod($rentStartDate, $rentEndDate);

            if ($pickupDate === null && $normalizedRentPeriod['start'] instanceof Carbon) {
                $pickupDate = $normalizedRentPeriod['start']->toDateString();
            }

            $normalizedPickupDate = $this->normalizePickupDate($pickupDate);

            if (! $pickupInfo) {
                $pickupInfoParts = array_values(array_filter([$pickupDate, $pickupTime], fn ($value) => $value !== null && $value !== ''));
                $pickupInfo = count($pickupInfoParts) ? implode(' ', $pickupInfoParts) : null;
            }

            $preparedOrderItems = $this->prepareOrderItems(
                $shop,
                (array) ($payload['items'] ?? []),
                $normalizedPickupDate,
                $normalizedRentPeriod['start'],
                $normalizedRentPeriod['end']
            );

            if ($preparedOrderItems['has_sale_items'] && (! $pickupDate || ! $pickupTime)) {
                Log::channel('order')->info('Order creation failed due to missing pickup date or time for sale items.', [
                    'shop_id' => $shop->id,
                    'email' => $payload['email'] ?? null,
                ]);
                throw new RuntimeException('Afhaaldatum en afhaaltijd zijn verplicht voor producten.');
            }

            $order = $this->createOrderWithUniqueNumber(
                $shop,
                $payload,
                $paymentMode,
                $pickupDate,
                $pickupTime,
                $pickupInfo,
                $isMailVerifiedFailed
            );

            $grandTotalCents = 0;

            foreach ($preparedOrderItems['items'] as $preparedItem) {
                $lineTotal = $this->fromCents((int) $preparedItem['line_total_cents']);

                $orderItem = $this->orderItemRepository->create($order, $preparedItem['product'], [
                    'product_name_snapshot' => $preparedItem['product_name_snapshot'],
                    'product_type_snapshot' => $preparedItem['product_type_snapshot'],
                    'base_price' => $preparedItem['base_price'],
                    'quantity' => $preparedItem['quantity'],
                    'rent_start_date' => $preparedItem['rent_start_date'],
                    'rent_end_date' => $preparedItem['rent_end_date'],
                    'line_total' => $lineTotal,
                ]);

                foreach ($preparedItem['selected_options'] as $option) {
                    $this->orderItemRepository->createOption($orderItem, $option);
                }

                $grandTotalCents += (int) $preparedItem['line_total_cents'];
            }

            $order = $this->orderRepository->updateTotalPrice($order, $this->fromCents($grandTotalCents));
            $order->load('items.options');
            $stripeCheckoutUrl = null;
            $stripeSessionId = null;
            $stripePublishableKey = null;

            if ($paymentMode === AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE) {
                $stripeSecretKey = $shop->stripeSecretKey();
                if (!$stripeSecretKey) {
                    Log::channel('order')->error('Stripe Secret Key is missing for this shop while trying to create a Stripe checkout session.', [
                        'shop_id' => $shop->id,
                        'email' => $payload['customer_email'] ?? null,
                    ]);
                    throw new RuntimeException('Betalen is momenteel niet beschikbaar. Probeer het later opnieuw.');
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
            $nonStripeOrderEmail = $shouldQueueOrderPlacedAfterCreate
                ? (string) $order->customer_email
                : null;

            return $this->formatOrderResponse($order, $paymentMode, $stripeCheckoutUrl, $stripePublishableKey, $stripeSessionId);
        });

        if ($createdOrderId !== null && $shouldQueueOrderPlacedAfterCreate) {
            $this->orderMailService->queueOrderPlaced($createdOrderId);
            $this->abuseUserEmailService->trackNonStripeOrder(
                $shop,
                (string) ($nonStripeOrderEmail ?? '')
            );
        }

        return $response;
    }

    private function orderCreateIdempotencySeconds(): int
    {
        $configured = (int) config('services.order.create_idempotency_seconds', 15);

        return max(0, min(120, $configured));
    }

    private function orderCreateFingerprint(Shop $shop, array $payload): string
    {
        $normalizedPayload = $this->normalizeOrderPayloadForFingerprint($payload);
        $encoded = json_encode(
            [
                'shop_id' => (int) $shop->id,
                'payload' => $normalizedPayload,
            ],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        if (! is_string($encoded) || $encoded === '') {
            $encoded = serialize([
                'shop_id' => (int) $shop->id,
                'payload' => $normalizedPayload,
            ]);
        }

        return hash('sha256', $encoded);
    }

    private function normalizeOrderPayloadForFingerprint(array $payload): array
    {
        unset($payload['turnstile_token'], $payload['hp_field'], $payload['hp_started_at']);

        return $this->sortArrayRecursively($payload);
    }

    private function sortArrayRecursively(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(fn ($item) => $this->sortArrayRecursively($item), $value);
        }

        ksort($value);
        foreach ($value as $key => $item) {
            $value[$key] = $this->sortArrayRecursively($item);
        }

        return $value;
    }

    private function orderCreateResponseCacheKey(string $fingerprint): string
    {
        return 'order:create:response:' . $fingerprint;
    }

    private function orderCreateLockCacheKey(string $fingerprint): string
    {
        return 'order:create:lock:' . $fingerprint;
    }

    public function createCheckoutSessionForExistingOrder(Shop $shop, string $checkoutSessionId, array $payload = []): array
    {
        if (! $shop->isStripePaymentEnabled()) {
            Log::channel('order')->error('Attempted to create a Stripe checkout session for a shop that does not have Stripe payment enabled.', [
                'shop_id' => $shop->id,
                'email' => $payload['customer_email'] ?? null,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $sessionId = trim($checkoutSessionId);
        if ($sessionId === '') {
            Log::channel('order')->error('Checkout session id is missing when trying to create a Stripe checkout session for an existing order.', [
                'shop_id' => $shop->id,
                'email' => $payload['customer_email'] ?? null,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $stripeSecretKey = $shop->stripeSecretKey();
        if (! $stripeSecretKey) {
            Log::channel('order')->error('Stripe Secret Key is missing for this shop while trying to create a Stripe checkout session.', [
                'shop_id' => $shop->id,
                'email' => $payload['customer_email'] ?? null,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $previousSession = $this->fetchStripeCheckoutSession($stripeSecretKey, $sessionId);
        $order = $this->resolveOrderFromStripeSession($shop, $previousSession);
        $this->assertStripeSessionMatchesOrder($order, $previousSession);
        $this->assertCurrentCheckoutSessionReference($order, $sessionId);

        if (PaymentStatus::isPaid((string) $order->payment_status)) {
            return [
                'order_number' => $order->order_number,
                'payment_status' => PaymentStatus::PAID->value,
                'checkout_url' => null,
                'checkout_session_id' => $order->payment_reference,
                'message' => 'Order is already paid.',
            ];
        }

        $stripeSessionStatus = strtolower((string) data_get($previousSession, 'status', ''));
        $stripePaymentStatus = PaymentStatus::normalize((string) data_get($previousSession, 'payment_status', ''));
        $existingCheckoutUrl = trim((string) data_get($previousSession, 'url', ''));
        if ($existingCheckoutUrl === '') {
            $existingCheckoutUrl = trim((string) data_get($order->payment_response, 'url', ''));
        }

        if ($stripePaymentStatus !== PaymentStatus::PAID->value && $stripeSessionStatus === 'open' && $existingCheckoutUrl !== '') {
            return [
                'order_number' => $order->order_number,
                'payment_status' => PaymentStatus::UNPAID->value,
                'checkout_url' => $existingCheckoutUrl,
                'checkout_session_id' => $sessionId,
                'message' => 'Existing checkout session is still active.',
            ];
        }

        $this->enforceCheckoutSessionRecreateCooldown($order);
        try {
            $checkoutSession = $this->createStripeCheckoutSession($shop, $order, $stripeSecretKey, $payload);
        } catch (\Throwable $exception) {
            Cache::forget($this->stripeCheckoutRecreateCooldownCacheKey($order));
            throw $exception;
        }

        $order->update([
            'payment_provider' => 'stripe',
            'payment_status' => PaymentStatus::UNPAID->value,
            'payment_reference' => $checkoutSession['id'],
            'payment_response' => $checkoutSession['raw_response'],
            'paid_at' => null,
        ]);

        return [
            'order_number' => $order->order_number,
            'payment_status' => PaymentStatus::UNPAID->value,
            'checkout_url' => $checkoutSession['url'],
            'checkout_session_id' => $checkoutSession['id'],
        ];
    }

    public function verifyStripeCheckoutSession(Shop $shop, string $checkoutSessionId): array
    {
        if (! $shop->isStripePaymentEnabled()) {
            Log::channel('order')->error('Attempted to verify a Stripe checkout session for a shop that does not have Stripe payment enabled.', [
                'shop_id' => $shop->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $stripeSecretKey = $shop->stripeSecretKey();
        if (! $stripeSecretKey) {
            Log::channel('order')->error('Stripe Secret Key is missing for this shop while trying to verify a Stripe checkout session.', [
                'shop_id' => $shop->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $session = $this->fetchStripeCheckoutSession($stripeSecretKey, $checkoutSessionId, [
            'expand' => ['payment_intent'],
        ]);
        $order = $this->resolveOrderFromStripeSession($shop, $session);
        $this->assertStripeSessionMatchesOrder($order, $session);

        $previousStatus = strtolower((string) $order->status);
        $wasPaidBefore = PaymentStatus::isPaid((string) $order->payment_status);
        $stripePaymentStatus = PaymentStatus::normalize((string) data_get($session, 'payment_status', ''));
        $stripeSessionStatus = strtolower((string) data_get($session, 'status', ''));

        $normalizedPaymentStatus = match (true) {
            $stripePaymentStatus === PaymentStatus::PAID->value => PaymentStatus::PAID->value,
            $stripeSessionStatus === 'expired' => PaymentStatus::EXPIRED->value,
            default => PaymentStatus::UNPAID->value,
        };

        // Never downgrade an already-paid order from webhook retries or late expiry events.
        if ($wasPaidBefore && $normalizedPaymentStatus !== PaymentStatus::PAID->value) {
            $normalizedPaymentStatus = PaymentStatus::PAID->value;
        }

        $nextStatus = $this->resolveNextOrderStatusForStripePayment($previousStatus, $normalizedPaymentStatus);

        $paidAt = $normalizedPaymentStatus === PaymentStatus::PAID->value
            ? ($order->paid_at ?: Carbon::now())
            : null;

        $order->update([
            // 'status' => $nextStatus,
            'payment_provider' => 'stripe',
            'payment_status' => $normalizedPaymentStatus,
            'payment_reference' => $checkoutSessionId,
            'payment_response' => $session,
            'paid_at' => $paidAt,
        ]);

        if (! $wasPaidBefore && $normalizedPaymentStatus === PaymentStatus::PAID->value) {
            $this->orderMailService->queueOrderPlaced((int) $order->id);
        }

        return [
            'order_number' => $order->order_number,
            'payment_status' => $order->payment_status,
            'is_paid' => PaymentStatus::isPaid((string) $order->payment_status),
            'stripe_payment_status' => $stripePaymentStatus,
            'stripe_session_status' => $stripeSessionStatus,
            'paid_at' => $order->paid_at?->toIso8601String(),
        ];
    }

    public function verifyStripeCheckoutSessionByOrderNumber(
        Shop $shop,
        string $orderNumber,
        ?string $expectedCheckoutSessionId = null
    ): array
    {
        /** @var Order|null $order */
        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            Log::channel('order')->error('Order not found for this shop.', [
                'shop_id' => $shop->id,
                'order_number' => $orderNumber,
            ]);
            throw new NotFoundHttpException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        if (strtolower((string) $order->payment_provider) !== 'stripe') {
            Log::channel('order')->error('Attempted to verify a Stripe checkout session for an order that does not have Stripe as payment provider.', [
                'shop_id' => $shop->id,
                'order_number' => $order->order_number,
                'payment_provider' => $order->payment_provider,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $checkoutSessionId = trim((string) $order->payment_reference);
        if ($checkoutSessionId === '') {
            Log::channel('order')->error('Stripe checkout session id not found for this order.', [
                'shop_id' => $shop->id,
                'order_number' => $order->order_number,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        if ($expectedCheckoutSessionId !== null) {
            $expectedSessionId = trim($expectedCheckoutSessionId);
            if ($expectedSessionId === '' || $expectedSessionId !== $checkoutSessionId) {
                Log::channel('order')->error('Current Stripe checkout session id does not match the expected session id.', [
                    'shop_id' => $shop->id,
                    'order_number' => $order->order_number,
                    'current_session_id' => $checkoutSessionId,
                    'expected_session_id' => $expectedSessionId,
                ]);
                throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
            }
        }

        return $this->verifyStripeCheckoutSession($shop, $checkoutSessionId);
    }

    public function markStripeOrderCancelled(Shop $shop, string $checkoutSessionId): array
    {
        if (! $shop->isStripePaymentEnabled()) {
            Log::channel('order')->error('Attempted to cancel a Stripe order for a shop that does not have Stripe payment enabled.', [
                'shop_id' => $shop->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $sessionId = trim($checkoutSessionId);
        if ($sessionId === '') {
            Log::channel('order')->error('Checkout session id is missing when trying to cancel a Stripe order.', [
                'shop_id' => $shop->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $stripeSecretKey = $shop->stripeSecretKey();
        if (! $stripeSecretKey) {
            Log::channel('order')->error('Stripe Secret Key is missing for this shop while trying to cancel a Stripe order.', [
                'shop_id' => $shop->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $session = $this->fetchStripeCheckoutSession($stripeSecretKey, $sessionId);
        $order = $this->resolveOrderFromStripeSession($shop, $session);
        $this->assertStripeSessionMatchesOrder($order, $session);
        $this->assertCurrentCheckoutSessionReference($order, $sessionId);

        if (PaymentStatus::isPaid((string) $order->payment_status)) {
            return [
                'order_number' => $order->order_number,
                'payment_status' => $order->payment_status,
                'is_paid' => true,
                'message' => 'Order is already paid.',
            ];
        }

        if (strtolower((string) $order->payment_provider) !== 'stripe') {
            Log::channel('order')->error('Attempted to cancel a Stripe order that does not have Stripe as payment provider.', [
                'shop_id' => $shop->id,
                'order_number' => $order->order_number,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $stripeSessionStatus = strtolower((string) data_get($session, 'status', ''));
        $stripePaymentStatus = PaymentStatus::normalize((string) data_get($session, 'payment_status', ''));

        if ($stripePaymentStatus === PaymentStatus::PAID->value) {
            return [
                'order_number' => $order->order_number,
                'status' => $order->status,
                'payment_status' => PaymentStatus::PAID->value,
                'is_paid' => true,
                'stripe_session_status' => $stripeSessionStatus,
                'message' => 'Stripe session is already paid.',
            ];
        }

        if ($stripeSessionStatus === 'open') {
            $expireResponse = Http::withToken($stripeSecretKey)
                ->timeout(20)
                ->post('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sessionId) . '/expire');

            if (! $expireResponse->successful()) {
                $errorCode = (string) data_get($expireResponse->json(), 'error.code', '');
                $errorMessage = (string) data_get($expireResponse->json(), 'error.message', '');
                if ($errorCode !== 'session_not_expireable') {
                    throw new RuntimeException(
                        $errorMessage !== ''
                            ? 'Stripe cancel failed: ' . $errorMessage
                            : 'Unable to expire Stripe checkout session.'
                    );
                }
            }
        }

        return [
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'is_paid' => PaymentStatus::isPaid((string) $order->payment_status),
            'stripe_session_status' => $stripeSessionStatus === '' ? 'unknown' : $stripeSessionStatus,
            'stripe_payment_status' => $stripePaymentStatus === '' ? 'unknown' : $stripePaymentStatus,
            'message' => 'Cancellation accepted. Final status will be updated by Stripe webhook.',
        ];
    }

    public function syncStripeCheckoutSessionFromWebhook(array $session): bool
    {
        Log::channel('webhook')->info('Processing Stripe webhook for checkout session.', [
            'order_number' => data_get($session, 'metadata.order_number', ''),
        ]);
        $sessionId = trim((string) data_get($session, 'id', ''));
        $orderNumber = trim((string) data_get($session, 'metadata.order_number', ''));
        $shopId = (int) data_get($session, 'metadata.shop_id', 0);

        if ($orderNumber === '') {
            return false;
        }

        $query = Order::query()->where('order_number', $orderNumber);
        if ($shopId > 0) {
            $query->where('shop_id', $shopId);
        }

        /** @var Order|null $order */
        $order = $query->first();
        if (! $order) {
            return false;
        }

        $this->assertStripeSessionMatchesOrder($order, $session);

        $previousStatus = strtolower((string) $order->status);
        $previousPaymentStatus = PaymentStatus::normalize((string) $order->payment_status) ?? PaymentStatus::UNPAID->value;
        $stripePaymentStatus = PaymentStatus::normalize((string) data_get($session, 'payment_status', ''));
        $stripeSessionStatus = strtolower((string) data_get($session, 'status', ''));

        $normalizedPaymentStatus = match (true) {
            $stripePaymentStatus === PaymentStatus::PAID->value => PaymentStatus::PAID->value,
            $stripeSessionStatus === 'expired' => PaymentStatus::EXPIRED->value,
            default => PaymentStatus::UNPAID->value,
        };

        if (
            $sessionId !== ''
            && (string) $order->payment_reference !== ''
            && (string) $order->payment_reference !== $sessionId
            && $normalizedPaymentStatus !== PaymentStatus::PAID->value
        ) {
            Log::channel('order')->info('Ignoring stale Stripe webhook event for non-paid session.', [
                'session_id' => $sessionId,
                'order_number' => $order->order_number,
                'current_payment_reference' => $order->payment_reference,
                'event_payment_status' => $normalizedPaymentStatus,
            ]);

            return true;
        }

        if ($previousPaymentStatus === PaymentStatus::PAID->value && $normalizedPaymentStatus !== PaymentStatus::PAID->value) {
            return true;
        }

        $nextStatus = $this->resolveNextOrderStatusForStripePayment($previousStatus, $normalizedPaymentStatus);

        $order->update([
            // 'status' => $nextStatus,
            'payment_provider' => 'stripe',
            'payment_status' => $normalizedPaymentStatus,
            'payment_reference' => $sessionId !== '' ? $sessionId : $order->payment_reference,
            'payment_response' => $session,
            'paid_at' => $normalizedPaymentStatus === PaymentStatus::PAID->value
                ? ($order->paid_at ?: Carbon::now())
                : null,
        ]);

        $becamePaidNow = $previousPaymentStatus !== PaymentStatus::PAID->value
            && $normalizedPaymentStatus === PaymentStatus::PAID->value;

        if ($becamePaidNow) {
            $this->orderMailService->queueOrderPlaced((int) $order->id);
        }

        if (! $becamePaidNow && $previousStatus !== $nextStatus) {
            $this->orderMailService->queueOrderStatusUpdated(
                (int) $order->id,
                $previousStatus,
                $nextStatus
            );
        }

        return true;
    }

    private function fetchStripeCheckoutSession(string $stripeSecretKey, string $checkoutSessionId, array $query = []): array
    {
        $sessionId = trim($checkoutSessionId);
        if ($sessionId === '') {
            throw new RuntimeException('Checkout session id is required.');
        }

        $response = Http::withToken($stripeSecretKey)
            ->timeout(20)
            ->get('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sessionId), $query);

        if (! $response->successful()) {
            $errorMessage = (string) data_get($response->json(), 'error.message', '');
            throw new RuntimeException(
                $errorMessage !== ''
                    ? 'Stripe request failed: ' . $errorMessage
                    : 'Unable to fetch Stripe checkout session.'
            );
        }

        $session = $response->json();
        if (! is_array($session)) {
                Log::channel('order')->error('Stripe checkout session response is not a valid array.', [
                'session_id' => $sessionId,
                'http_status' => $response->status(),
                'stripe_request_id' => $response->header('Request-Id'),
                'stripe_error_code' => (string) data_get($response->json(), 'error.code', ''),
                'stripe_error_type' => (string) data_get($response->json(), 'error.type', ''),
                'stripe_error_message' => (string) Str::limit((string) data_get($response->json(), 'error.message', ''), 200),
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        return $session;
    }

    private function resolveOrderFromStripeSession(Shop $shop, array $session): Order
    {
        $orderNumber = trim((string) data_get($session, 'metadata.order_number', ''));
        if ($orderNumber === '') {
            Log::channel('order')->error('Stripe session metadata is missing order number.', [
                'shop_id' => $shop->id,
                'session_id' => data_get($session, 'id'),
                'metadata' => data_get($session, 'metadata', []),
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $sessionShopId = trim((string) data_get($session, 'metadata.shop_id', ''));
        if ($sessionShopId !== '' && (int) $sessionShopId !== (int) $shop->id) {
            Log::channel('order')->error('Stripe session shop metadata does not match the current shop.', [
                'shop_id' => $shop->id,
                'session_id' => data_get($session, 'id'),
                'metadata_shop_id' => $sessionShopId,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        /** @var Order|null $order */
        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            Log::channel('order')->info('Order not found for Stripe session metadata.', [
                'shop_id' => $shop->id,
                'session_id' => data_get($session, 'id'),
                'metadata' => data_get($session, 'metadata', []),
            ]);
            throw new NotFoundHttpException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        return $order;
    }

    private function assertStripeSessionMatchesOrder(Order $order, array $session): void
    {
        $sessionOrderNumber = trim((string) data_get($session, 'metadata.order_number', ''));
        if ($sessionOrderNumber === '' || $sessionOrderNumber !== (string) $order->order_number) {
            Log::channel('order')->error('Stripe session order metadata does not match the resolved order.', [
                'shop_id' => $order->shop_id,
                'order_number' => $order->order_number,
                'resolved_order_id' => $order->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $sessionOrderId = trim((string) data_get($session, 'metadata.order_id', ''));
        if ($sessionOrderId !== '' && (int) $sessionOrderId !== (int) $order->id) {
            Log::channel('order')->error('Stripe session order id metadata does not match the resolved order.', [
                'shop_id' => $order->shop_id,
                'order_number' => $order->order_number,
                'resolved_order_id' => $order->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $sessionShopId = trim((string) data_get($session, 'metadata.shop_id', ''));
        if ($sessionShopId !== '' && (int) $sessionShopId !== (int) $order->shop_id) {
            Log::info('Stripe session shop metadata does not match the resolved order shop.', [
                'shop_id' => $order->shop_id,
                'order_number' => $order->order_number,
                'resolved_order_id' => $order->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $currency = strtolower(trim((string) data_get($session, 'currency', '')));
        if ($currency === '' || $currency !== 'eur') {
            Log::channel('order')->error('Stripe session currency is missing or not EUR.', [
                'shop_id' => $order->shop_id,
                'order_number' => $order->order_number,
                'resolved_order_id' => $order->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $amountTotal = data_get($session, 'amount_total');
        if (! is_numeric($amountTotal)) {
            Log::channel('order')->error('Stripe session amount total is missing or invalid.', [
                'shop_id' => $order->shop_id,
                'order_number' => $order->order_number,
                'resolved_order_id' => $order->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }

        $expectedAmount = $this->toCents($order->total_price);
        if ((int) $amountTotal !== $expectedAmount) {
            Log::channel('order')->error('Stripe session amount mismatch.', [
                'shop_id' => $order->shop_id,
                'order_number' => $order->order_number,
                'resolved_order_id' => $order->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }
    }

    private function assertCurrentCheckoutSessionReference(Order $order, string $checkoutSessionId): void
    {
        $currentReference = trim((string) $order->payment_reference);
        if ($currentReference !== '' && $currentReference !== $checkoutSessionId) {
            Log::channel('order')->error('Current order payment reference does not match the provided checkout session id.', [
                'shop_id' => $order->shop_id,
                'order_number' => $order->order_number,
                'resolved_order_id' => $order->id,
            ]);
            throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
        }
    }

    private function resolveNextOrderStatusForStripePayment(string $currentOrderStatus, string $normalizedPaymentStatus): string
    {
        $currentStatus = strtolower(trim($currentOrderStatus));

        if ($normalizedPaymentStatus === PaymentStatus::PAID->value) {
            $candidateStatus = OrderStatus::CONFIRMED->value;

            return OrderStatus::canTransition($currentStatus, $candidateStatus)
                ? $candidateStatus
                : $currentStatus;
        }

        if (in_array($normalizedPaymentStatus, [PaymentStatus::FAILED->value, PaymentStatus::EXPIRED->value], true)) {
            $candidateStatus = OrderStatus::CANCELLED->value;

            return OrderStatus::canTransition($currentStatus, $candidateStatus)
                ? $candidateStatus
                : $currentStatus;
        }

        return $currentStatus;
    }

    private function resolveProduct(int $shopId, string|int $encryptedProductId): Product
    {
        $productId = $this->decryptId($encryptedProductId, 'Invalid product id.');

        $product = Product::query()
            ->with(['optionGroups.values'])
            ->where('shop_id', $shopId)
            ->find($productId);

        if (! $product || ! $product->is_active) {
            Log::channel('order')->error('Product not found or inactive.', [
                'shop_id' => $shopId,
                'product_id' => $productId,
            ]);
            throw new RuntimeException('Product niet gevonden.');
        }

        return $product;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array{
     *     items: array<int, array{
     *         product: Product,
     *         product_name_snapshot: string,
     *         product_type_snapshot: string,
     *         base_price: float,
     *         quantity: int,
     *         rent_start_date: string|null,
     *         rent_end_date: string|null,
     *         selected_options: array<int, array<string, mixed>>,
     *         line_total_cents: int
     *     }>,
     *     has_sale_items: bool,
     *     has_rent_items: bool
     * }
     */
    private function prepareOrderItems(
        Shop $shop,
        array $items,
        ?Carbon $pickupDate,
        ?Carbon $rentStartDate,
        ?Carbon $rentEndDate
    ): array {
        $preparedItems = [];
        $hasSaleItems = false;
        $hasRentItems = false;
        $requestedRentalQuantities = [];
        $rentalProducts = [];

        foreach ($items as $itemPayload) {
            $product = $this->resolveProduct($shop->id, $itemPayload['product_id']);
            $selectedOptions = $this->mapSelectedOptions($product, $itemPayload['options'] ?? []);
            $quantity = max((int) ($itemPayload['quantity'] ?? 1), 1);
            $lineTotalCents = $this->calculateLineTotalInCents($product, $quantity, $selectedOptions);
            $productType = $product->normalizedProductType();

            $itemRentStartDate = null;
            $itemRentEndDate = null;
            if ($productType === Product::TYPE_RENT) {
                $hasRentItems = true;

                if (! $rentStartDate || ! $rentEndDate) {
                    throw new RuntimeException('De start- en einddatum van de huur zijn verplicht voor producten.');
                }

                $this->assertRentPeriodAvailableForProduct($product, $rentStartDate, $rentEndDate);

                $itemRentStartDate = $rentStartDate->toDateString();
                $itemRentEndDate = $rentEndDate->toDateString();
                $requestedRentalQuantities[$product->id] = ($requestedRentalQuantities[$product->id] ?? 0) + $quantity;
                $rentalProducts[$product->id] = $product;
            } else {
                $hasSaleItems = true;
                $this->assertPickupDateAvailableForProduct($product, $pickupDate);
            }

            $preparedItems[] = [
                'product' => $product,
                'product_name_snapshot' => (string) $product->name,
                'product_type_snapshot' => $productType,
                'base_price' => (float) $product->price,
                'quantity' => $quantity,
                'rent_start_date' => $itemRentStartDate,
                'rent_end_date' => $itemRentEndDate,
                'selected_options' => $selectedOptions,
                'line_total_cents' => $lineTotalCents,
            ];
        }

        if ($hasRentItems && (! $rentStartDate || ! $rentEndDate)) {
            throw new RuntimeException('De start- en einddatum van de huur zijn verplicht voor producten.');
        }

        if ($hasRentItems) {
            foreach ($requestedRentalQuantities as $productId => $requestedQuantity) {
                $this->assertRentalStockAvailable(
                    $rentalProducts[$productId],
                    (int) $requestedQuantity,
                    $rentStartDate,
                    $rentEndDate
                );
            }
        }

        return [
            'items' => $preparedItems,
            'has_sale_items' => $hasSaleItems,
            'has_rent_items' => $hasRentItems,
        ];
    }

    private function normalizePickupDate(?string $pickupDate): ?Carbon
    {
        if ($pickupDate === null) {
            return null;
        }

        try {
            return Carbon::parse($pickupDate)->startOfDay();
        } catch (\Throwable) {
            throw new RuntimeException('Invalid pickup date. Please select a valid date.');
        }
    }

    private function assertPickupDateAvailableForProduct(Product $product, ?Carbon $pickupDate): void
    {
        if (! $pickupDate) {
            return;
        }

        $pickupWindow = $this->normalizeProductPickupWindow($product);
        if (! $pickupWindow) {
            return;
        }

        $windowStart = $pickupWindow['start'];
        $windowEnd = $pickupWindow['end'];
        $minimumPickupDate = $windowStart->copy()->addDays(2);
        $startLabel = $windowStart->toDateString();
        $endLabel = $windowEnd->toDateString();
        $minimumLabel = $minimumPickupDate->toDateString();

        if ($minimumPickupDate->gt($windowEnd)) {
            throw new RuntimeException(
                "Er is geen geldige ophaaldatum beschikbaar voor '{$product->name}' in het geconfigureerde venster ({$startLabel} tot {$endLabel})."
            );
        }

        if ($pickupDate->lt($minimumPickupDate)) {
            if ($minimumLabel === $endLabel) {
                throw new RuntimeException(
                    "Geselecteerde ophaaldatum is niet beschikbaar voor {$product->name}."
                );
            }

            throw new RuntimeException(
                "Geselecteerde ophaaldatum is niet beschikbaar voor {$product->name}."
            );
        }

        if ($pickupDate->lt($windowStart) || $pickupDate->gt($windowEnd)) {
            if ($startLabel === $endLabel) {
                throw new RuntimeException(
                    "Geselecteerde ophaaldatum is niet beschikbaar voor {$product->name}."
                );
            }

            throw new RuntimeException(
                "Geselecteerde ophaaldatum is niet beschikbaar voor {$product->name}."
            );
        }
    }

    private function assertRentPeriodAvailableForProduct(Product $product, Carbon $rentStartDate, Carbon $rentEndDate): void
    {
        $pickupWindow = $this->normalizeProductPickupWindow($product);
        if (! $pickupWindow) {
            return;
        }

        $windowStart = $pickupWindow['start'];
        $windowEnd = $pickupWindow['end'];
        if ($rentStartDate->lt($windowStart) || $rentEndDate->gt($windowEnd)) {
            $startLabel = $windowStart->toDateString();
            $endLabel = $windowEnd->toDateString();

            if ($startLabel === $endLabel) {
                throw new RuntimeException(
                    "Geselecteerde huurperiode is niet beschikbaar voor '{$product->name}'. Kies alstublieft {$startLabel}."
                );
            }

            throw new RuntimeException(
                "Geselecteerde huurperiode is niet beschikbaar voor '{$product->name}'. Kies alstublieft een andere periode."
            );
        }
    }

    /**
     * @return array{start: Carbon, end: Carbon}|null
     */
    private function normalizeProductPickupWindow(Product $product): ?array
    {
        $startRaw = trim((string) ($product->pickup_start_date ?? ''));
        $endRaw = trim((string) ($product->pickup_end_date ?? ''));

        if ($startRaw === '' && $endRaw === '') {
            return null;
        }

        try {
            $start = $startRaw !== '' ? Carbon::parse($startRaw)->startOfDay() : null;
            $end = $endRaw !== '' ? Carbon::parse($endRaw)->startOfDay() : null;
        } catch (\Throwable) {
            throw new RuntimeException("Product '{$product->name}' heeft een ongeldige ophaaldatumconfiguratie.");
        }

        if (! $start && ! $end) {
            return null;
        }

        if (! $start) {
            $start = $end->copy();
        }

        if (! $end) {
            $end = $start->copy();
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    /**
     * @return array{start: ?Carbon, end: ?Carbon}
     */
    private function normalizeRentalPeriod(?string $rentStartDate, ?string $rentEndDate): array
    {
        if ($rentStartDate === null && $rentEndDate === null) {
            return [
                'start' => null,
                'end' => null,
            ];
        }

        if ($rentStartDate === null || $rentEndDate === null) {
            throw new RuntimeException('De start- en einddatum van de huur zijn verplicht voor producten..');
        }

        try {
            $start = Carbon::parse($rentStartDate)->startOfDay();
            $end = Carbon::parse($rentEndDate)->startOfDay();
        } catch (\Throwable) {
            throw new RuntimeException('De gekozen huurperiode is ongeldig. Kies geldige datums.');
        }

        if ($end->lt($start)) {
            throw new RuntimeException('De einddatum van de huur moet hetzelfde zijn als of na de startdatum van de huur.');
        }

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    private function assertRentalStockAvailable(
        Product $product,
        int $requestedQuantity,
        ?Carbon $rentStartDate,
        ?Carbon $rentEndDate
    ): void {
        if ($product->normalizedProductType() !== Product::TYPE_RENT) {
            return;
        }

        if (! $rentStartDate || ! $rentEndDate) {

            throw new RuntimeException('De huurstart- en einddatum zijn verplicht voor huurproducten.');
        }

        $stockQuantity = (int) ($product->stock_quantity ?? 0);
        if ($stockQuantity < 1) {
            throw new RuntimeException("De huurvoorraad is niet geconfigureerd voor product '{$product->name}'.");
        }

        // $bookedQuantity = (int) DB::table('order_items')
        //     ->join('orders', 'orders.id', '=', 'order_items.order_id')
        //     ->where('order_items.product_id', $product->id)
        //     ->where('order_items.product_type_snapshot', Product::TYPE_RENT)
        //     ->whereNotNull('order_items.rent_start_date')
        //     ->whereNotNull('order_items.rent_end_date')
        //     ->where('orders.status', '!=', 'cancelled')
        //     ->whereDate('order_items.rent_start_date', '<=', $rentEndDate->toDateString())
        //     ->whereDate('order_items.rent_end_date', '>=', $rentStartDate->toDateString())
        //     ->lockForUpdate()
        //     ->sum('order_items.quantity');

        // if (($bookedQuantity + $requestedQuantity) > $stockQuantity) {
        //     throw new RuntimeException(
        //         "Not enough rental stock available for {$product->name} in the selected period."
        //     );
        // }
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
                throw new RuntimeException('Geselecteerde optiegroep behoort niet tot het product.');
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
                throw new RuntimeException("Verplichte optiegroep {$group->name} ontbreekt.");
            }

            if ($isSingleSelectType && count($entries) > 1) {
                throw new RuntimeException("Optiegroep {$group->name} staat slechts één selectie toe.");
            }

            $seenValueIds = [];

            foreach ($entries as $entry) {
                $requestedOption = $entry['option'];
                $valueName = null;
                $textValue = isset($requestedOption['text_value']) ? trim((string) $requestedOption['text_value']) : null;
                $priceImpact = 0.0;

                if ($type === 'text') {
                    if ((bool) $group->is_required && $textValue === '') {
                        throw new RuntimeException("Verplicht tekstinvoer voor optiegroep {$group->name} ontbreekt.");
                    }
                } else {
                    if (empty($requestedOption['option_value_id'])) {
                        throw new RuntimeException("Optiewaarde is verplicht voor {$group->name}.");
                    }

                    $valueId = $this->decryptId($requestedOption['option_value_id'], 'Ongeldige optiewaarde-id.');
                    /** @var ProductOptionValue|null $value */
                    $value = $group->values->firstWhere('id', $valueId);

                    if (! $value) {
                        throw new RuntimeException('Geselecteerde optiewaarde behoort niet tot de optiegroep.');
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
            Log::channel('order')->error('Attempted to create a Stripe checkout session with non-positive order total.', [
                'shop_id' => $shop->id,
                'email' => $order->customer_email,
                'order_number' => $order->order_number,
                'order_total' => $order->total_price,
            ]);
            throw new RuntimeException('Het totaalbedrag van de bestelling moet groter zijn dan 0 voor een Stripe-betaling.');
        }

        $baseUrl = $this->resolveShopBaseUrl($shop);
        $checkoutExpiresAt = $this->stripeCheckoutExpiresAt($shop);
        $defaultSuccessUrl = $baseUrl . '/?payment=success&order=' . urlencode((string) $order->order_number);
        $defaultCancelUrl = $baseUrl . '/?payment=cancel&order=' . urlencode((string) $order->order_number);

        $requestedSuccessUrl = isset($payload['success_url']) && is_string($payload['success_url']) && trim($payload['success_url']) !== ''
            ? trim($payload['success_url'])
            : null;
        $requestedCancelUrl = isset($payload['cancel_url']) && is_string($payload['cancel_url']) && trim($payload['cancel_url']) !== ''
            ? trim($payload['cancel_url'])
            : null;
        $resolvedSuccessUrl = $this->resolveAllowedStripeSuccessUrl($shop, $requestedSuccessUrl, $defaultSuccessUrl);
        $resolvedCancelUrl = $this->resolveAllowedStripeCancelUrl($shop, $requestedCancelUrl, $defaultCancelUrl);
        $resolvedCancelParts = parse_url($resolvedCancelUrl);
        $cancelHandlerOrigin = $baseUrl;
        if (
            is_array($resolvedCancelParts)
            && isset($resolvedCancelParts['scheme'], $resolvedCancelParts['host'])
            && is_string($resolvedCancelParts['scheme'])
            && is_string($resolvedCancelParts['host'])
        ) {
            $cancelHandlerOrigin = strtolower($resolvedCancelParts['scheme']) . '://' . strtolower($resolvedCancelParts['host']);
            if (isset($resolvedCancelParts['port']) && is_numeric($resolvedCancelParts['port'])) {
                $cancelHandlerOrigin .= ':' . (int) $resolvedCancelParts['port'];
            }
        }

        $cancelHandlerQuery = [];
        parse_str((string) (parse_url($resolvedCancelUrl, PHP_URL_QUERY) ?? ''), $cancelHandlerQuery);
        if (! isset($cancelHandlerQuery['payment']) || trim((string) $cancelHandlerQuery['payment']) === '') {
            $cancelHandlerQuery['payment'] = 'cancel';
        }
        if (! isset($cancelHandlerQuery['shop_id']) || trim((string) $cancelHandlerQuery['shop_id']) === '') {
            $cancelHandlerQuery['shop_id'] = (string) ApiId::encode((int) $shop->id);
        }
        $cancelHandlerPath = URL::temporarySignedRoute(
            'stripe.payment.cancel',
            Carbon::createFromTimestamp($checkoutExpiresAt),
            array_merge(['order' => (string) $order->order_number], $cancelHandlerQuery),
            false
        );
        $cancelUrl = rtrim($cancelHandlerOrigin, '/') . $cancelHandlerPath;

        $successUrl = $this->prepareStripeRedirectUrl(
            $resolvedSuccessUrl,
            'success',
            $order->order_number,
            true
        );

        $checkoutPayload = [
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'expires_at' => $checkoutExpiresAt,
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
            throw new RuntimeException('Stripe-checkout-URL niet geretourneerd.');
        }
        if ($checkoutSessionId === '') {
            throw new RuntimeException('Stripe-checkout-sessie-id niet geretourneerd.');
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

    private function prepareStripeRedirectUrl(
        string $url,
        string $paymentState,
        string $orderNumber,
        bool $appendCheckoutSessionId = false
    ): string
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
        if ($appendCheckoutSessionId && (! isset($query['checkout_session_id']) || $query['checkout_session_id'] === '')) {
            $query['checkout_session_id'] = '{CHECKOUT_SESSION_ID}';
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
        if ($appendCheckoutSessionId && $queryString !== '') {
            // Stripe requires the literal token {CHECKOUT_SESSION_ID} in success_url.
            // If URL-encoded, Stripe won't interpolate it.
            $queryString = preg_replace('/%7BCHECKOUT_SESSION_ID%7D/i', '{CHECKOUT_SESSION_ID}', $queryString) ?? $queryString;
        }
        if ($queryString !== '') {
            $rebuiltUrl .= '?' . $queryString;
        }

        if (! empty($parts['fragment'])) {
            $rebuiltUrl .= '#' . $parts['fragment'];
        }

        return $rebuiltUrl;
    }

    private function resolveAllowedStripeSuccessUrl(Shop $shop, ?string $requestedSuccessUrl, string $defaultSuccessUrl): string
    {
        if (! is_string($requestedSuccessUrl) || trim($requestedSuccessUrl) === '') {
            return $defaultSuccessUrl;
        }

        $normalizedUrl = trim($requestedSuccessUrl);
        if (! $this->isAllowedStripeRedirectUrl($shop, $normalizedUrl)) {
            Log::channel('order')->warning('Rejected untrusted Stripe success redirect URL. Falling back to default URL.', [
                'shop_id' => $shop->id,
                'requested_success_url_host' => strtolower((string) (parse_url($normalizedUrl, PHP_URL_HOST) ?? '')),
                'requested_success_url_scheme' => strtolower((string) (parse_url($normalizedUrl, PHP_URL_SCHEME) ?? '')),
                'requested_success_url_fingerprint' => hash('sha256', $normalizedUrl),
            ]);

            return $defaultSuccessUrl;
        }

        return $normalizedUrl;
    }

    private function resolveAllowedStripeCancelUrl(Shop $shop, ?string $requestedCancelUrl, string $defaultCancelUrl): string
    {
        if (! is_string($requestedCancelUrl) || trim($requestedCancelUrl) === '') {
            return $defaultCancelUrl;
        }

        $normalizedUrl = trim($requestedCancelUrl);
        if (! $this->isAllowedStripeRedirectUrl($shop, $normalizedUrl)) {
            Log::channel('order')->warning('Rejected untrusted Stripe cancel redirect URL. Falling back to default URL.', [
                'shop_id' => $shop->id,
                'requested_cancel_url_host' => strtolower((string) (parse_url($normalizedUrl, PHP_URL_HOST) ?? '')),
                'requested_cancel_url_scheme' => strtolower((string) (parse_url($normalizedUrl, PHP_URL_SCHEME) ?? '')),
                'requested_cancel_url_fingerprint' => hash('sha256', $normalizedUrl),
            ]);

            return $defaultCancelUrl;
        }

        return $normalizedUrl;
    }

    private function isAllowedStripeRedirectUrl(Shop $shop, string $url): bool
    {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower(trim((string) $parts['scheme']));
        if (! in_array($scheme, $this->allowedStripeRedirectSchemes(), true)) {
            return false;
        }

        $host = strtolower(trim((string) $parts['host']));
        if ($host === '') {
            return false;
        }

        return in_array($host, $this->allowedStripeRedirectHosts($shop), true);
    }

    /**
     * @return array<int, string>
     */
    private function allowedStripeRedirectSchemes(): array
    {
        $schemes = ['https'];
        if (app()->environment('local')) {
            $schemes[] = 'http';
        }

        return $schemes;
    }

    /**
     * @return array<int, string>
     */
    private function allowedStripeRedirectHosts(Shop $shop): array
    {
        $allowedHosts = [];

        $shopDomainHost = strtolower(trim((string) ($shop->domain_host ?? '')));
        if ($shopDomainHost !== '') {
            $allowedHosts[] = $shopDomainHost;
        }

        $shopDomainUrlHost = $this->extractHostFromUrl((string) ($shop->domain_url ?? ''));
        if ($shopDomainUrlHost !== null) {
            $allowedHosts[] = $shopDomainUrlHost;
        }

        $appUrlHost = $this->extractHostFromUrl((string) config('app.url'));
        if ($appUrlHost !== null) {
            $allowedHosts[] = $appUrlHost;
        }

        $configuredHosts = config('services.stripe.redirect_allowed_hosts', []);
        if (is_array($configuredHosts)) {
            foreach ($configuredHosts as $configuredHost) {
                $normalizedConfiguredHost = strtolower(trim((string) $configuredHost));
                if ($normalizedConfiguredHost !== '') {
                    $allowedHosts[] = $normalizedConfiguredHost;
                }
            }
        }

        if (app()->environment('local')) {
            $allowedHosts[] = 'localhost';
            $allowedHosts[] = '127.0.0.1';
            $allowedHosts[] = '::1';
        }

        return array_values(array_unique(array_filter($allowedHosts)));
    }

    private function extractHostFromUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || trim($host) === '') {
            $host = parse_url('//' . ltrim($url, '/'), PHP_URL_HOST);
        }

        if (! is_string($host) || trim($host) === '') {
            return null;
        }

        return strtolower(trim($host));
    }

    private function resolveShopBaseUrl(Shop $shop): string
    {
        $domainUrl = trim((string) ($shop->domain_url ?? ''));
        if ($domainUrl !== '') {
            $normalized = $this->normalizeAbsoluteBaseUrl($domainUrl);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        $domainHost = strtolower(trim((string) ($shop->domain_host ?? '')));
        if ($domainHost !== '') {
            return 'https://' . $domainHost;
        }

        return rtrim((string) config('app.url'), '/');
    }

    private function normalizeAbsoluteBaseUrl(string $url): ?string
    {
        $candidate = trim($url);
        if ($candidate === '') {
            return null;
        }

        if (! preg_match('/^https?:\/\//i', $candidate)) {
            $candidate = 'https://' . ltrim($candidate, '/');
        }

        $parts = parse_url($candidate);
        if ($parts === false || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $normalized = $scheme . '://' . strtolower((string) $parts['host']);
        if (isset($parts['port']) && is_numeric($parts['port'])) {
            $normalized .= ':' . (int) $parts['port'];
        }

        $path = trim((string) ($parts['path'] ?? ''));
        if ($path !== '' && $path !== '/') {
            $normalized .= '/' . trim($path, '/');
        }

        return rtrim($normalized, '/');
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
        return 'ORD_' . strtoupper((string) Str::ulid());
    }

    private function createOrderWithUniqueNumber(
        Shop $shop,
        array $payload,
        string $paymentMode,
        ?string $pickupDate,
        ?string $pickupTime,
        ?string $pickupInfo,
        bool $isMailVerifiedFailed = false
    ): Order {
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return $this->orderRepository->create([
                    'shop_id' => $shop->id,
                    'order_number' => $this->generateOrderNumber(),
                    'customer_name' => $payload['customer_name'],
                    'customer_email' => $payload['customer_email'],
                    'is_mail_verified_failed' => $isMailVerifiedFailed,
                    'customer_phone' => $payload['customer_phone'],
                    'pickup_date' => $pickupDate,
                    'pickup_time' => $pickupTime,
                    'pickup_info' => $pickupInfo,
                    'notes' => $payload['notes'] ?? $payload['remark'] ?? null,
                    'total_price' => 0,
                    'status' => OrderStatus::default(),
                    'payment_provider' => $paymentMode === AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE ? 'stripe' : null,
                    'payment_status' => $paymentMode === AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE
                        ? PaymentStatus::UNPAID->value
                        : PaymentStatus::NOT_REQUIRED->value,
                ]);
            } catch (QueryException $exception) {
                if (! $this->isDuplicateOrderNumberException($exception) || $attempt === $maxAttempts) {
                    throw $exception;
                }
            }
        }
        Log::channel('order')->error('Failed to generate a unique order number after multiple attempts.', [
            'shop_id' => $shop->id,
            'email' => $payload['customer_email'],
        ]);
        throw new RuntimeException('Er is een serverfout opgetreden. Probeer het later opnieuw.');
    }

    private function isDuplicateOrderNumberException(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        if (! in_array($sqlState, ['23000', '23505'], true)) {
            return false;
        }

        $message = strtolower($exception->getMessage());

        return (str_contains($message, 'duplicate') || str_contains($message, 'unique'))
            && (str_contains($message, 'order_number') || str_contains($message, 'orders_order_number_unique'));
    }

    private function stripeCheckoutExpiresAt(Shop $shop): int
    {
        $minutes = $shop->stripeCheckoutExpiresMinutes();

        return now()->addMinutes($minutes)->timestamp;
    }

    private function enforceCheckoutSessionRecreateCooldown(Order $order): void
    {
        $cooldownSeconds = $this->stripeCheckoutRecreateCooldownSeconds();
        if ($cooldownSeconds <= 0) {
            return;
        }

        $cacheKey = $this->stripeCheckoutRecreateCooldownCacheKey($order);
        $added = Cache::add($cacheKey, time(), now()->addSeconds($cooldownSeconds));
        if (! $added) {
            throw new RuntimeException('Wacht alstublieft voordat u een nieuwe checkout-sessie aanvraagt.');
        }
    }

    private function stripeCheckoutRecreateCooldownCacheKey(Order $order): string
    {
        return 'stripe:checkout:recreate:' . $order->id;
    }

    private function stripeCheckoutRecreateCooldownSeconds(): int
    {
        $configured = (int) config('services.stripe.checkout_recreate_cooldown_seconds', 30);

        return max(0, min(300, $configured));
    }
}
