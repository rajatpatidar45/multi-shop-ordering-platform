<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SyncPendingStripePaymentJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $orderId
    ) {
        $this->onQueue('sync-payments-status');
    }

    public function handle(): void
    {
        /** @var Order|null $order */
        $order = Order::query()->with('shop')->find($this->orderId);
        if (! $order) {
            Log::channel('sync-pending-stripe')->warning('Stripe pending payment sync skipped because order was not found.', [
                'order_id' => $this->orderId,
            ]);
            return;
        }

        try {
            $this->verifyStripeOrderForSync($order);
        } catch (\Throwable $exception) {
            Log::channel('sync-pending-stripe')->error('Stripe pending payment sync failed for order job.', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'shop_id' => $order->shop_id,
                'checkout_session_id' => $order->payment_reference,
                'error_message' => $exception->getMessage(),
                'exception_class' => $exception::class,
            ]);

            throw $exception;
        }
    }

    private function verifyStripeOrderForSync(Order $order): void
    {
        $order->loadMissing('shop');

        if (! $order->shop) {
            throw new RuntimeException('Shop not found for this order.');
        }

        if (! $order->shop->isStripePaymentEnabled()) {
            throw new RuntimeException('Stripe is not enabled for this shop.');
        }

        if (strtolower((string) $order->payment_provider) !== 'stripe') {
            throw new RuntimeException('Order payment provider is not stripe.');
        }

        $checkoutSessionId = trim((string) $order->payment_reference);
        if ($checkoutSessionId === '') {
            throw new RuntimeException('Missing checkout session id on order.');
        }

        $stripeSecretKey = $order->shop->stripeSecretKey();
        if (! $stripeSecretKey) {
            throw new RuntimeException('Stripe secret key is missing for this shop.');
        }

        $session = $this->fetchStripeCheckoutSession($stripeSecretKey, $checkoutSessionId);
        $sessionId = trim((string) data_get($session, 'id', ''));
        if ($sessionId === '') {
            throw new RuntimeException('Stripe checkout session id is missing in Stripe response.');
        }

        if ($sessionId !== $checkoutSessionId) {
            throw new RuntimeException('Stripe session id mismatch for this order.');
        }

        $metadataOrderNumber = trim((string) data_get($session, 'metadata.order_number', ''));
        if ($metadataOrderNumber !== '' && $metadataOrderNumber !== (string) $order->order_number) {
            throw new RuntimeException('Stripe metadata order number does not match.');
        }

        $metadataShopId = trim((string) data_get($session, 'metadata.shop_id', ''));
        if ($metadataShopId !== '' && (int) $metadataShopId !== (int) $order->shop_id) {
            throw new RuntimeException('Stripe metadata shop id does not match.');
        }

        $stripePaymentStatus = PaymentStatus::normalize((string) data_get($session, 'payment_status', ''));
        $stripeSessionStatus = strtolower((string) data_get($session, 'status', ''));

        $normalizedPaymentStatus = match (true) {
            $stripePaymentStatus === PaymentStatus::PAID->value => PaymentStatus::PAID->value,
            $stripeSessionStatus === 'expired' => PaymentStatus::EXPIRED->value,
            default => PaymentStatus::UNPAID->value,
        };

        $currentPaymentStatus = PaymentStatus::normalize((string) $order->payment_status);
        if ($currentPaymentStatus !== PaymentStatus::UNPAID->value) {
            Log::channel('sync-pending-stripe')->info('Stripe pending payment sync skipped order because payment_status is no longer unpaid.', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'shop_id' => $order->shop_id,
                'current_payment_status' => $currentPaymentStatus,
            ]);
            return;
        }

        $updateData = [
            'payment_status' => $normalizedPaymentStatus,
        ];

        if ($normalizedPaymentStatus === PaymentStatus::PAID->value) {
            $updateData['paid_at'] = now();
            $updateData['payment_reference'] = $checkoutSessionId;
            $updateData['payment_response'] = $session;
        }

        if ($normalizedPaymentStatus === PaymentStatus::EXPIRED->value) {
            $updateData['status'] = OrderStatus::CANCELLED->value;
        }

        $previousStatus = PaymentStatus::normalize((string) $order->payment_status) ?? PaymentStatus::UNPAID->value;
        $order->update($updateData);

        Log::channel('sync-pending-stripe')->info('Stripe pending payment sync processed order job.', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'shop_id' => $order->shop_id,
            'checkout_session_id' => $order->payment_reference,
            'previous_payment_status' => $previousStatus,
            'new_payment_status' => $normalizedPaymentStatus,
        ]);
    }

    private function fetchStripeCheckoutSession(string $stripeSecretKey, string $checkoutSessionId): array
    {
        $sessionId = trim($checkoutSessionId);
        if ($sessionId === '') {
            throw new RuntimeException('Stripe checkout session id is required.');
        }

        $response = Http::withToken($stripeSecretKey)
            ->acceptJson()
            ->get('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sessionId), [
                'expand' => ['payment_intent'],
            ]);

        if ($response->failed()) {
            $errorMessage = trim((string) data_get($response->json(), 'error.message', ''));
            $message = $errorMessage !== ''
                ? 'Stripe request failed: ' . $errorMessage
                : 'Unable to fetch Stripe checkout session.';
            throw new RuntimeException($message);
        }

        $session = $response->json();
        if (! is_array($session)) {
            throw new RuntimeException('Stripe checkout session response is not a valid array.');
        }

        return $session;
    }
}
