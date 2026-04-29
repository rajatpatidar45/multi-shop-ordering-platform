<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\SubCategory;
use App\Services\OrderService;
use App\Utils\AppSettingKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StripeRedirectUrlSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['api.encrypt_ids' => false]);
        config(['services.order_abuse.enabled' => false]);
        config(['app.url' => 'https://platform.example']);
    }

    public function test_untrusted_success_url_falls_back_to_default_and_cancel_url_uses_signed_cancel_handler(): void
    {
        [$shop, $product] = $this->createStripeCatalog('secure-shop-a.example');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_123',
            ], 200),
        ]);

        /** @var OrderService $orderService */
        $orderService = $this->app->make(OrderService::class);
        $response = $orderService->createOrder($shop, [
            'customer_name' => 'Security User',
            'customer_email' => 'security.user@example.com',
            'customer_phone' => '+3200000000',
            'pickup_date' => '2026-04-20',
            'pickup_time' => '10:00',
            'payment_mode' => AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE,
            'success_url' => 'https://evil.example/phish',
            'cancel_url' => 'https://evil.example/cancel',
            'items' => [
                [
                    'product_id' => (string) $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $orderNumber = (string) ($response['order_number'] ?? '');
        $this->assertNotSame('', $orderNumber);

        $expectedSuccessUrl = 'https://platform.example/?payment=success&order=' . urlencode($orderNumber) . '&checkout_session_id={CHECKOUT_SESSION_ID}';

        Http::assertSent(function (Request $request) use ($expectedSuccessUrl, $orderNumber): bool {
            if ($request->url() !== 'https://api.stripe.com/v1/checkout/sessions') {
                return false;
            }

            $payload = $request->data();
            $cancelUrl = (string) ($payload['cancel_url'] ?? '');
            $cancelParts = parse_url($cancelUrl);
            if ($cancelParts === false) {
                return false;
            }

            parse_str((string) ($cancelParts['query'] ?? ''), $cancelQuery);

            return ($payload['success_url'] ?? null) === $expectedSuccessUrl
                && strtolower((string) ($cancelParts['host'] ?? '')) === 'platform.example'
                && (string) ($cancelParts['path'] ?? '') === '/api/stripe/cancel/' . urlencode($orderNumber)
                && ($cancelQuery['payment'] ?? null) === 'cancel'
                && isset($cancelQuery['expires'], $cancelQuery['signature'])
                && (string) $cancelQuery['expires'] !== ''
                && (string) $cancelQuery['signature'] !== '';
        });
    }

    public function test_allowed_success_url_for_shop_domain_is_preserved(): void
    {
        [$shop, $product] = $this->createStripeCatalog('secure-shop-b.example');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_456',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_456',
            ], 200),
        ]);

        /** @var OrderService $orderService */
        $orderService = $this->app->make(OrderService::class);
        $response = $orderService->createOrder($shop, [
            'customer_name' => 'Allowed User',
            'customer_email' => 'allowed.user@example.com',
            'customer_phone' => '+3200000000',
            'pickup_date' => '2026-04-21',
            'pickup_time' => '11:00',
            'payment_mode' => AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE,
            'success_url' => 'https://secure-shop-b.example/return?source=checkout',
            'cancel_url' => 'https://evil.example/cancel',
            'items' => [
                [
                    'product_id' => (string) $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $orderNumber = (string) ($response['order_number'] ?? '');
        $this->assertNotSame('', $orderNumber);

        Http::assertSent(function (Request $request) use ($orderNumber): bool {
            if ($request->url() !== 'https://api.stripe.com/v1/checkout/sessions') {
                return false;
            }

            $payload = $request->data();
            $successUrl = (string) ($payload['success_url'] ?? '');
            $cancelUrl = (string) ($payload['cancel_url'] ?? '');

            $successParts = parse_url($successUrl);
            if ($successParts === false) {
                return false;
            }

            parse_str((string) ($successParts['query'] ?? ''), $successQuery);

            return strtolower((string) ($successParts['host'] ?? '')) === 'secure-shop-b.example'
                && ($successQuery['source'] ?? null) === 'checkout'
                && ($successQuery['payment'] ?? null) === 'success'
                && ($successQuery['order'] ?? null) === $orderNumber
                && ($successQuery['checkout_session_id'] ?? null) === '{CHECKOUT_SESSION_ID}'
                && str_starts_with($cancelUrl, 'https://platform.example/api/stripe/cancel/' . urlencode($orderNumber));
        });
    }

    /**
     * @return array{0: Shop, 1: Product}
     */
    private function createStripeCatalog(string $domainHost): array
    {
        $shop = Shop::query()->create([
            'name' => 'Stripe Redirect Shop',
            'email' => 'shop@example.com',
            'is_active' => true,
            'domain_host' => $domainHost,
            'domain_url' => 'https://' . $domainHost,
        ]);

        AppSetting::query()->create([
            'shop_id' => $shop->id,
            'key' => AppSettingKeys::SHOP_PAYMENT_MODE,
            'value' => AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE,
        ]);

        AppSetting::query()->create([
            'shop_id' => $shop->id,
            'key' => AppSettingKeys::SHOP_STRIPE_SECRET_KEY,
            'value' => 'sk_test_secure',
        ]);

        AppSetting::query()->create([
            'shop_id' => $shop->id,
            'key' => AppSettingKeys::SHOP_STRIPE_PUBLISHABLE_KEY,
            'value' => 'pk_test_secure',
        ]);

        $category = Category::query()->create([
            'shop_id' => $shop->id,
            'name' => 'Category A',
            'is_active' => true,
        ]);

        $subcategory = SubCategory::query()->create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Subcategory A',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'shop_id' => $shop->id,
            'subcategory_id' => $subcategory->id,
            'name' => 'Product A',
            'price' => '10.00',
            'is_active' => true,
        ]);

        return [$shop, $product];
    }
}
