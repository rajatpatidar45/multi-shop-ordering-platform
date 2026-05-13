<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Order;
use App\Models\Shop;
use App\Utils\AppSettingKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StripeWebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Cache::flush();
    }

    public function test_webhook_rejects_valid_signature_from_another_tenant_secret(): void
    {
        $shopA = $this->createShop('shop-a.test', 'Shop A');
        $shopB = $this->createShop('shop-b.test', 'Shop B');

        $this->setStripeWebhookSecret($shopA, 'whsec_shop_a');
        $this->setStripeWebhookSecret($shopB, 'whsec_shop_b');

        $order = $this->createStripeOrder($shopB, 'ORD_SECURITY_B', 'cs_test_security_b', 49.99);

        $event = $this->stripeCheckoutEventPayload(
            'evt_cross_tenant_invalid',
            $order,
            'cs_test_security_b',
            'paid'
        );

        $response = $this->postStripeWebhook($event, 'whsec_shop_a');

        $response->assertStatus(400);
        $response->assertJson([
            'message' => 'Invalid Stripe webhook signature.',
        ]);

        $order->refresh();
        $this->assertSame('unpaid', (string) $order->payment_status);
    }

    public function test_webhook_accepts_shop_secret_and_ignores_replayed_event_id(): void
    {
        $shop = $this->createShop('shop-replay.test', 'Replay Shop');
        $this->setStripeWebhookSecret($shop, 'whsec_replay_shop');

        $order = $this->createStripeOrder($shop, 'ORD_REPLAY_1', 'cs_test_replay_1', 29.99);

        $event = $this->stripeCheckoutEventPayload(
            'evt_replay_test',
            $order,
            'cs_test_replay_1',
            'paid'
        );

        $firstResponse = $this->postStripeWebhook($event, 'whsec_replay_shop');
        $firstResponse->assertStatus(200);
        $firstResponse->assertJson([
            'received' => true,
        ]);

        $order->refresh();
        $this->assertSame('paid', (string) $order->payment_status);

        $secondResponse = $this->postStripeWebhook($event, 'whsec_replay_shop');
        $secondResponse->assertStatus(200);
        $secondResponse->assertJson([
            'received' => true,
            'duplicate' => true,
        ]);
    }

    private function createShop(string $domainHost, string $name): Shop
    {
        return Shop::query()->create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
            'is_active' => true,
            'domain_host' => $domainHost,
            'domain_url' => 'https://' . $domainHost,
        ]);
    }

    private function setStripeWebhookSecret(Shop $shop, string $secret): void
    {
        AppSetting::query()->updateOrCreate(
            [
                'shop_id' => $shop->id,
                'key' => AppSettingKeys::SHOP_STRIPE_WEBHOOK_SECRET,
            ],
            [
                'value' => $secret,
            ]
        );
    }

    private function createStripeOrder(Shop $shop, string $orderNumber, string $sessionId, float $totalPrice): Order
    {
        return Order::query()->create([
            'shop_id' => $shop->id,
            'order_number' => $orderNumber,
            'customer_name' => 'Webhook User',
            'customer_email' => 'webhook.user@example.com',
            'customer_phone' => '+3200000000',
            'pickup_info' => 'Pickup',
            'notes' => null,
            'total_price' => $totalPrice,
            'status' => 'pending',
            'payment_provider' => 'stripe',
            'payment_status' => 'unpaid',
            'payment_reference' => $sessionId,
            'payment_response' => null,
        ]);
    }

    private function stripeCheckoutEventPayload(string $eventId, Order $order, string $sessionId, string $paymentStatus): array
    {
        return [
            'id' => $eventId,
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => $sessionId,
                    'object' => 'checkout.session',
                    'status' => $paymentStatus === 'paid' ? 'complete' : 'open',
                    'payment_status' => $paymentStatus,
                    'currency' => 'eur',
                    'amount_total' => (int) round(((float) $order->total_price) * 100),
                    'metadata' => [
                        'order_id' => (string) $order->id,
                        'order_number' => (string) $order->order_number,
                        'shop_id' => (string) $order->shop_id,
                    ],
                ],
            ],
        ];
    }

    private function postStripeWebhook(array $event, string $secret): TestResponse
    {
        $payload = json_encode($event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (! is_string($payload)) {
            $this->fail('Unable to encode Stripe webhook payload.');
        }

        $signature = $this->stripeSignatureHeader($payload, $secret);

        return $this->call(
            'POST',
            '/api/stripe/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Stripe-Signature' => $signature,
            ],
            $payload
        );
    }

    private function stripeSignatureHeader(string $payload, string $secret): string
    {
        $timestamp = time();
        $signedPayload = $timestamp . '.' . $payload;
        $signature = hash_hmac('sha256', $signedPayload, $secret);

        return 't=' . $timestamp . ',v1=' . $signature;
    }
}
