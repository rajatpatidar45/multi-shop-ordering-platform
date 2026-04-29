<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SyncPendingStripePayments extends Command
{
    protected $signature = 'payments:sync-pending-stripe
        {--minutes=5 : Minimum age (in minutes) before checking unpaid Stripe orders}
        {--limit=200 : Maximum number of orders to process in one run}
        {--shop-id= : Optional shop id to process only one shop}';

    protected $description = 'Sync unpaid Stripe orders with Stripe and update payment_status.';

    public function handle(): int
    {
        $minutes = max(1, (int) $this->option('minutes'));
        $limit = max(1, (int) $this->option('limit'));
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : null;
        $threshold = Carbon::now()->subMinutes($minutes);
        $thresholdIso = $threshold->toIso8601String();

        Log::channel('sync-pending-stripe')->info('Stripe pending payment sync started.', [
            'minutes' => $minutes,
            'limit' => $limit,
            'shop_id' => $shopId,
            'threshold' => $thresholdIso,
        ]);

        $query = Order::query()
            ->with('shop')
            ->where('payment_provider', 'stripe')
            ->where('payment_status', PaymentStatus::UNPAID->value)
            ->whereNotNull('payment_reference')
            ->where('created_at', '<=', $threshold)
            ->orderBy('id');

        if ($shopId !== null) {
            $query->where('shop_id', $shopId);
        }

        $orders = $query->limit($limit)->get();
        $eligibleCount = $orders->count();

        Log::channel('sync-pending-stripe')->info('Stripe pending payment sync fetched eligible orders.', [
            'minutes' => $minutes,
            'limit' => $limit,
            'shop_id' => $shopId,
            'threshold' => $thresholdIso,
            'eligible_count' => $eligibleCount,
        ]);

        if ($orders->isEmpty()) {
            $this->info('No unpaid Stripe orders eligible for sync.');
            Log::channel('sync-pending-stripe')->info('Stripe pending payment sync finished with no eligible orders.');
            return self::SUCCESS;
        }

        $processed = 0;
        $paid = 0;
        $failed = 0;
        $unpaid = 0;
        $errors = 0;

        foreach ($orders as $order) {
            $processed++;

            if (! $order->shop) {
                $errors++;
                $this->warn("Order {$order->order_number}: shop not found, skipped.");
                Log::channel('sync-pending-stripe')->warning('Stripe pending payment sync skipped order because shop was missing.', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'shop_id' => $order->shop_id,
                ]);
                continue;
            }

            try {
                $previousStatus = PaymentStatus::normalize((string) $order->payment_status) ?? PaymentStatus::UNPAID->value;
                $result = $this->verifyStripeOrderForSync($order);

                $status = PaymentStatus::normalize((string) ($result['payment_status'] ?? PaymentStatus::UNPAID->value))
                    ?? PaymentStatus::UNPAID->value;

                if ($status === PaymentStatus::PAID->value) {
                    $paid++;
                } elseif ($status === PaymentStatus::FAILED->value || $status === PaymentStatus::EXPIRED->value) {
                    $failed++;
                } else {
                    $unpaid++;
                }

                Log::channel('sync-pending-stripe')->info('Stripe pending payment sync processed order.', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'shop_id' => $order->shop_id,
                    'checkout_session_id' => $order->payment_reference,
                    'previous_payment_status' => $previousStatus,
                    'new_payment_status' => $status,
                ]);
            } catch (Throwable $exception) {
                $errors++;
                $this->warn("Order {$order->order_number}: {$exception->getMessage()}");
                Log::channel('sync-pending-stripe')->error('Stripe pending payment sync failed for order.', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'shop_id' => $order->shop_id,
                    'checkout_session_id' => $order->payment_reference,
                    'error_message' => $exception->getMessage(),
                    'exception_class' => $exception::class,
                ]);
            }
        }

        $this->info("Stripe pending sync completed. Processed={$processed}, paid={$paid}, failed={$failed}, unpaid={$unpaid}, errors={$errors}");
        Log::channel('sync-pending-stripe')->info('Stripe pending payment sync completed.', [
            'processed' => $processed,
            'paid' => $paid,
            'failed' => $failed,
            'unpaid' => $unpaid,
            'errors' => $errors,
            'result' => $errors > 0 ? 'failure' : 'success',
        ]);

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function verifyStripeOrderForSync(Order $order): array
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

        $updateData = [
            'payment_status' => $normalizedPaymentStatus,
        ];

        if ($normalizedPaymentStatus === PaymentStatus::PAID->value) {
            $updateData['status'] = OrderStatus::CONFIRMED->value;
            $updateData['paid_at'] = now();
            $updateData['payment_reference'] = $checkoutSessionId;
            $updateData['payment_response'] = $session;
        }

        if ($normalizedPaymentStatus === PaymentStatus::EXPIRED->value) {
            $updateData['status'] = OrderStatus::CANCELLED->value;
        }

        $order->update($updateData);

        return [
            'order_number' => $order->order_number,
            'payment_status' => $order->payment_status,
            'is_paid' => PaymentStatus::isPaid((string) $order->payment_status),
            'stripe_payment_status' => $stripePaymentStatus,
            'stripe_session_status' => $stripeSessionStatus,
        ];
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
