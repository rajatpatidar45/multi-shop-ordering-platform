<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponserTrait;
use App\Models\Order;
use App\Models\Shop;
use App\Services\OrderService;
use App\Services\ValidationMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PaymentController extends Controller
{
    use ApiResponserTrait;

    public function __construct(
        private readonly OrderService $orderService,
        private readonly ValidationMessageService $validationMessageService
    ) {
    }

    public function create(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'checkout_session_id' => 'required|string|max:255',
                'success_url' => 'nullable|url|max:1000',
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            /** @var Shop $shop */
            $shop = $request->attributes->get('shop');
            $data = $this->orderService->createCheckoutSessionForExistingOrder(
                $shop,
                (string) $validator->validated()['checkout_session_id'],
                $validator->validated()
            );
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            Log::error('Failed to create Stripe checkout session.', [
                'shop_id' => $shop->id ?? null,
                'checkout_session_id' => $validator->validated()['checkout_session_id'] ?? null,
                'message' => $exception->getMessage(),
            ]);
            return $this->errorResponse('Unable to create Stripe checkout session.', null, Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->successResponse($data, Response::HTTP_OK, 'Stripe checkout session created successfully.');
    }

    public function webhook(Request $request): JsonResponse
    {
        Log::channel('webhook')->info('Received Stripe webhook event.');
        $payload = $request->getContent();
        $signatureHeader = (string) $request->header('Stripe-Signature', '');

        if ($signatureHeader === '') {
            return response()->json(['message' => 'Invalid signature.'], Response::HTTP_BAD_REQUEST);
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            Log::channel('webhook')->warning('Received invalid Stripe webhook payload.', [
                'payload' => $payload,
            ]);
            return response()->json(['message' => 'Invalid signature.'], Response::HTTP_BAD_REQUEST);
        }

        $eventType = (string) data_get($event, 'type', '');
        $object = data_get($event, 'data.object');
        $supportedEventTypes = ['checkout.session.completed', 'checkout.session.expired'];

        // This endpoint only handles checkout session events.
        if (! is_array($object) || ! in_array($eventType, $supportedEventTypes, true)) {
            return response()->json(['received' => true], Response::HTTP_OK);
        }

        $metadataShopId = (int) data_get($object, 'metadata.shop_id', 0);
        if ($metadataShopId <= 0) {
            Log::channel('webhook')->warning('Stripe webhook event missing valid shop_id in metadata.', [
                'event_id' => (string) data_get($event, 'id', ''),
                'event_type' => $eventType,
                'metadata' => data_get($object, 'metadata', []),
            ]);
            return response()->json(['message' => 'Invalid Signature.'], Response::HTTP_BAD_REQUEST);
        }

        $shop = Shop::query()->find($metadataShopId);
        if (! $shop) {
            Log::channel('webhook')->warning('Stripe webhook event references non-existent shop.', [
                'event_id' => (string) data_get($event, 'id', ''),
                'event_type' => $eventType,
                'metadata' => data_get($object, 'metadata', []),
            ]);
            return response()->json(['message' => 'Invalid Signature.'], Response::HTTP_BAD_REQUEST);
        }

        $webhookSecret = $shop->stripeWebhookSecret();
        if (!$webhookSecret) {
            Log::channel('webhook')->warning('Stripe webhook secret is not configured for shop.', [
                'shop_id' => $shop->id,
                'event_type' => $eventType,
            ]);
            return response()->json(['message' => 'Invalid signature.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        if (! $this->isStripeWebhookSignatureValid($payload, $signatureHeader, $webhookSecret)) {
            return response()->json(['message' => 'Invalid Stripe webhook signature.'], Response::HTTP_BAD_REQUEST);
        }

        $shop = $this->resolveStripeWebhookShop($object);
        if (! $shop) {
            Log::channel('webhook')->warning('Unable to resolve shop for Stripe webhook event.', [
                'event_id' => (string) data_get($event, 'id', ''),
                'event_type' => $eventType,
                'metadata' => data_get($object, 'metadata', []),
            ]);

            return response()->json(['message' => 'Invalid signature.'], Response::HTTP_BAD_REQUEST);
        }
        $eventId = trim((string) data_get($event, 'id', ''));
        if ($eventId !== '' && ! $this->claimStripeWebhookEvent($eventId)) {
            Log::channel('webhook')->info('Ignoring duplicate Stripe webhook event.', [
                'event_id' => $eventId,
                'event_type' => $eventType,
                'shop_id' => $shop->id,
            ]);

            return response()->json([
                'received' => true,
                'duplicate' => true,
            ], Response::HTTP_OK);
        }

        try {
            $this->orderService->syncStripeCheckoutSessionFromWebhook($object);
        } catch (\Throwable $exception) {
            if ($eventId !== '') {
                $this->releaseStripeWebhookEvent($eventId);
            }

            Log::channel('webhook')->error('Stripe webhook processing failed.', [
                'event_type' => $eventType,
                'event_id' => $eventId,
                'shop_id' => $shop->id,
                'message' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Webhook processing failed.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json(['received' => true], Response::HTTP_OK);
    }

    private function resolveStripeWebhookShop(array $session): ?Shop
    {
        $metadataShopId = (int) data_get($session, 'metadata.shop_id', 0);
        $orderNumber = trim((string) data_get($session, 'metadata.order_number', ''));
        $shop = null;

        if ($metadataShopId > 0) {
            $shop = Shop::query()->find($metadataShopId);
        }

        if ($orderNumber !== '') {
            /** @var Order|null $order */
            $order = Order::query()
                ->select(['id', 'shop_id', 'order_number'])
                ->where('order_number', $orderNumber)
                ->first();

            if ($order) {
                if ($metadataShopId > 0 && (int) $order->shop_id !== $metadataShopId) {
                    Log::warning('Stripe webhook metadata shop/order mismatch.', [
                        'metadata_shop_id' => $metadataShopId,
                        'resolved_order_shop_id' => $order->shop_id,
                        'order_number' => $orderNumber,
                        'session_id' => data_get($session, 'id'),
                    ]);

                    return null;
                }

                if (! $shop) {
                    $shop = Shop::query()->find((int) $order->shop_id);
                }
            }
        }

        return $shop;
    }

    private function isStripeWebhookSignatureValid(string $payload, string $signatureHeader, string $secret): bool
    {
        try {
            Webhook::constructEvent($payload, $signatureHeader, $secret);

            return true;
        } catch (SignatureVerificationException|\UnexpectedValueException $exception) {
            return false;
        }
    }

    private function claimStripeWebhookEvent(string $eventId): bool
    {
        return Cache::add(
            $this->stripeWebhookEventCacheKey($eventId),
            time(),
            now()->addSeconds($this->stripeWebhookReplayTtlSeconds())
        );
    }

    private function releaseStripeWebhookEvent(string $eventId): void
    {
        Cache::forget($this->stripeWebhookEventCacheKey($eventId));
    }

    private function stripeWebhookEventCacheKey(string $eventId): string
    {
        return 'stripe:webhook:event:' . trim($eventId);
    }

    private function stripeWebhookReplayTtlSeconds(): int
    {
        $configured = (int) config('services.stripe.webhook_replay_ttl_seconds', 86400);

        return max(60, min(604800, $configured));
    }

    public function verify(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'order_number' => 'required|string|max:255',
                'checkout_session_id' => 'required|string|max:255',
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            /** @var Shop $shop */
            $shop = $request->attributes->get('shop');
            $validated = $validator->validated();
            $checkoutSessionId = trim((string) $validated['checkout_session_id']);
            $orderNumber = trim((string) $validated['order_number']);
            $data = $this->orderService->verifyStripeCheckoutSessionByOrderNumber(
                $shop,
                $orderNumber,
                $checkoutSessionId
            );
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            Log::channel('webhook')->error('Error verifying Stripe checkout session: ' . $exception->getMessage(), [
                'exception' => $exception,
                'shop_id' => $request->attributes->get('shop')->id ?? null,
                'checkout_session_id' => $validator->validated()['checkout_session_id'] ?? null,
                'order_number' => $validator->validated()['order_number'] ?? null,
            ]);
            return $this->errorResponse('Unable to verify Stripe checkout session.', null, Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $responsePayload = [
            'order_number' => (string) ($data['order_number'] ?? $orderNumber),
            'payment_status' => (string) ($data['payment_status'] ?? PaymentStatus::UNPAID->value),
            'is_paid' => (bool) ($data['is_paid'] ?? false),
            'paid_at' => $data['paid_at'] ?? null,
        ];

        return $this->successResponse($responsePayload, Response::HTTP_OK, 'Stripe checkout session verified successfully.');
    }

    public function fallbackVerifyAction(Request $request, string $order): JsonResponse
    {
        $validator = Validator::make(
            array_merge($request->all(), ['order' => $order]),
            [
                'order' => 'required|string|max:255',
                'checkout_session_id' => 'required|string|max:255',
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );

        if ($validator->fails()) {
            return $this->errorResponse('Order not found.', null, Response::HTTP_NOT_FOUND);
        }

        /** @var Shop|null $shop */
        $shop = $request->attributes->get('shop');
        if (! $shop) {
            return $this->errorResponse('Order not found.', null, Response::HTTP_NOT_FOUND);
        }

        $validated = $validator->validated();
        $orderNumber = trim((string) $validated['order']);
        $expectedCheckoutSessionId = trim((string) $validated['checkout_session_id']);

        /** @var Order|null $resolvedOrder */
        $resolvedOrder = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (! $resolvedOrder) {
            return $this->errorResponse('Order not found.', null, Response::HTTP_NOT_FOUND);
        }

        $currentPaymentStatus = PaymentStatus::normalize((string) $resolvedOrder->payment_status) ?? PaymentStatus::UNPAID->value;
        if (PaymentStatus::isPaid($currentPaymentStatus)) {
            return $this->successResponse([
                'payment_status' => PaymentStatus::PAID->value,
            ], Response::HTTP_OK, 'Payment already verified.');
        }

        if (! PaymentStatus::requiresVerification($currentPaymentStatus)) {
            return $this->successResponse([
                'payment_status' => $currentPaymentStatus,
            ], Response::HTTP_OK, 'Payment status does not require fallback verification.');
        }

        $checkoutSessionId = trim((string) $resolvedOrder->payment_reference);
        if ($checkoutSessionId === '' || ! hash_equals($checkoutSessionId, $expectedCheckoutSessionId)) {
            Log::channel('order')->warning('Fallback Stripe verification rejected due to checkout session mismatch.', [
                'shop_id' => $shop->id,
                'order_number' => $resolvedOrder->order_number,
                'provided_session_fingerprint' => hash('sha256', $expectedCheckoutSessionId),
            ]);

            return $this->errorResponse('Order not found.', null, Response::HTTP_NOT_FOUND);
        }

        $stripeSecretKey = $shop->stripeSecretKey();
        if (! $stripeSecretKey) {
            return $this->errorResponse('Stripe is not configured for this shop.', null, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $cooldownSeconds = max(5, min(60, (int) config('services.stripe.fallback_verify_cooldown_seconds', 15)));
        $fallbackCooldownCacheKey = 'stripe:fallback:verify:cooldown:' . $shop->id . ':' . sha1((string) $resolvedOrder->order_number . '|' . $checkoutSessionId);
        if (! Cache::add($fallbackCooldownCacheKey, time(), now()->addSeconds($cooldownSeconds))) {
            return $this->successResponse([
                'payment_status' => $currentPaymentStatus,
            ], Response::HTTP_OK, 'Fallback verification recently requested. Please wait.');
        }

        try {
            $this->orderService->verifyStripeCheckoutSessionByOrderNumber(
                $shop,
                (string) $resolvedOrder->order_number,
                $checkoutSessionId
            );
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            Log::error('Fallback Stripe verification failed.', [
                'shop_id' => $shop->id,
                'order_number' => $resolvedOrder->order_number,
                'message' => $exception->getMessage(),
            ]);

            return $this->errorResponse('Unable to verify Stripe checkout session.', null, Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->successResponse([
            'payment_status' => (string) $resolvedOrder->fresh()->payment_status,
        ], Response::HTTP_OK, 'Fallback verification completed.');
    }

    public function successAction(Request $request, string $order): JsonResponse
    {
        $validator = Validator::make(
            array_merge($request->all(), ['order' => $order]),
            [
                'order' => 'required|string|max:255',
                'checkout_session_id' => 'required|string|max:255',
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );

        if ($validator->fails()) {
            return $this->errorResponse('Order not found.', null, Response::HTTP_NOT_FOUND);
        }

        try {
            /** @var Shop $shop */
            $shop = $request->attributes->get('shop');
            $validated = $validator->validated();
            $orderNumber = trim((string) $validated['order']);
            $expectedCheckoutSessionId = trim((string) ($validated['checkout_session_id'] ?? ''));

            /** @var Order|null $resolvedOrder */
            $resolvedOrder = Order::query()
                ->select(['id', 'shop_id', 'order_number', 'status', 'payment_provider', 'payment_status', 'payment_reference', 'payment_response'])
                ->where('shop_id', $shop->id)
                ->where('order_number', $orderNumber)
                ->first();

            if (! $resolvedOrder) {
                return $this->errorResponse('Order not found.', null, Response::HTTP_NOT_FOUND);
            }

            $currentCheckoutSessionId = trim((string) ($resolvedOrder->payment_reference ?? ''));
            if ($currentCheckoutSessionId === '' || ! hash_equals($currentCheckoutSessionId, $expectedCheckoutSessionId)) {
                Log::channel('order')->warning('Stripe payment status lookup rejected due to checkout session mismatch.', [
                    'shop_id' => $shop->id,
                    'order_number' => $orderNumber,
                    'provided_session_fingerprint' => hash('sha256', $expectedCheckoutSessionId),
                ]);

                return $this->errorResponse('Order not found.', null, Response::HTTP_NOT_FOUND);
            }

            $normalizedPaymentStatus = PaymentStatus::normalize((string) $resolvedOrder->payment_status)
                ?? PaymentStatus::UNPAID->value;
            $normalizedOrderStatus = strtolower(trim((string) $resolvedOrder->status));
            $stripeSessionStatus = strtolower(trim((string) data_get($resolvedOrder->payment_response, 'status', '')));

            $status = PaymentStatus::PENDING->value;
            if ($normalizedPaymentStatus === PaymentStatus::PAID->value) {
                $status = 'paid';
            } elseif ($stripeSessionStatus === 'expired') {
                $status = 'expired';
            } elseif ($normalizedOrderStatus === OrderStatus::CANCELLED->value || $normalizedPaymentStatus === PaymentStatus::CANCELLED->value) {
                $status = 'cancelled';
            } elseif ($normalizedPaymentStatus === PaymentStatus::FAILED->value) {
                $status = 'failed';
            } elseif ($normalizedPaymentStatus === PaymentStatus::NOT_REQUIRED->value && strtolower((string) $resolvedOrder->payment_provider) !== 'stripe') {
                $status = 'paid';
            }

            $message = match ($status) {
                'paid' => 'Payment successful. Your order is confirmed.',
                'failed' => 'Payment failed. Please try again.',
                'cancelled', 'expired' => 'Payment cancelled or expired.',
                default => 'Thank you! We received your payment request. Your payment is being verified. Please do not place another order.',
            };

            return $this->successResponse([
                'status' => $status,
                'message' => $message,
                'is_final' => in_array($status, ['paid', 'failed', 'cancelled', 'expired'], true),
                'order_number' => (string) $resolvedOrder->order_number,
            ], Response::HTTP_OK, 'Payment status fetched successfully.');
        } catch (\Throwable $exception) {
            Log::error('Error fetching Stripe payment status: ' . $exception->getMessage(), [
                'exception' => $exception,
                'shop_id' => $request->attributes->get('shop')->id ?? null,
                'order_number' => trim((string) $order),
            ]);

            return $this->errorResponse('Unable to fetch payment status.', null, Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function cancelAction(Request $request, string $order)
    {
        /** @var Shop|null $shop */
        $shop = $request->attributes->get('shop');
        if (! $shop) {
            abort(404);
        }

        /** @var Order|null $resolvedOrder */
        $resolvedOrder = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', trim($order))
            ->first();

        if (! $resolvedOrder) {
            abort(404);
        }

        $orderNumber = (string) $resolvedOrder->order_number;
        $checkoutSessionId = trim((string) $resolvedOrder->payment_reference);
        $providedCheckoutSessionId = trim((string) $request->query('checkout_session_id', ''));
        if ($providedCheckoutSessionId !== '' && ($checkoutSessionId === '' || ! hash_equals($checkoutSessionId, $providedCheckoutSessionId))) {
            abort(404);
        }

        $paymentStatus = PaymentStatus::normalize((string) $resolvedOrder->payment_status) ?? PaymentStatus::UNPAID->value;
        $shopId = trim((string) $request->query('shop_id', ''));

        if ($paymentStatus === PaymentStatus::PAID->value) {
            $successUrl = '/thank-you?payment=success&order=' . urlencode($orderNumber);
            if ($shopId !== '') {
                $successUrl .= '&shop_id=' . urlencode($shopId);
            }
            if ($checkoutSessionId !== '') {
                $successUrl .= '&checkout_session_id=' . urlencode($checkoutSessionId);
            }

            return redirect($successUrl);
        }

        $cancelRedirectUrl = '/';
        if ($shopId !== '') {
            $cancelRedirectUrl .= '?shop_id=' . urlencode($shopId);
        }

        return redirect($cancelRedirectUrl);
    }

}
