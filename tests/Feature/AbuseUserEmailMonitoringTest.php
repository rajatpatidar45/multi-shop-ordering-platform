<?php

namespace Tests\Feature;

use App\Mail\AbuseUserEmailAlertMail;
use App\Models\AbuseUserEmail;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\SubCategory;
use App\Models\User;
use App\Services\AbuseUserEmailService;
use App\Services\OrderService;
use App\Utils\AppSettingKeys;
use App\Utils\Constants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class AbuseUserEmailMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['api.encrypt_ids' => false]);
        config(['services.order_abuse.threshold' => 10]);
        config(['services.order_abuse.enabled' => true]);
        Queue::fake();
    }

    public function test_non_stripe_orders_over_threshold_create_abuse_entry_and_send_alert(): void
    {
        Mail::fake();

        [$shop, $product] = $this->createCatalog('abuse-alert-shop.test');
        $shopAdmin = User::query()->create([
            'name' => 'Shop Admin',
            'email' => 'shop-admin@example.com',
            'password' => 'password123',
            'role' => Constants::USER_TYPE_SHOP_ADMIN,
            'shop_id' => $shop->id,
        ]);

        /** @var OrderService $orderService */
        $orderService = $this->app->make(OrderService::class);

        for ($i = 1; $i <= 11; $i++) {
            $orderService->createOrder($shop, [
                'customer_name' => 'Repeated User',
                'customer_email' => 'valid.user@example.com',
                'customer_phone' => '+3200000000',
                'pickup_date' => now()->addDays(10)->toDateString(),
                'pickup_time' => '10:00',
                'payment_mode' => 'normal',
                'items' => [
                    [
                        'product_id' => (string) $product->id,
                        'quantity' => 1,
                    ],
                ],
            ]);
        }

        $entry = AbuseUserEmail::query()
            ->where('shop_id', $shop->id)
            ->where('email', 'valid.user@example.com')
            ->first();

        $this->assertNotNull($entry);
        $this->assertSame(11, (int) $entry->non_stripe_order_count);
        $this->assertFalse((bool) $entry->is_blocked);
        $this->assertNotNull($entry->first_flagged_at);
        $this->assertNotNull($entry->last_alerted_at);
        $this->assertSame(11, (int) $entry->last_alert_order_count);

        Mail::assertSent(AbuseUserEmailAlertMail::class, 1);
        Mail::assertSent(AbuseUserEmailAlertMail::class, function (AbuseUserEmailAlertMail $mail) use ($shopAdmin) {
            return $mail->hasTo($shopAdmin->email)
                && count($mail->cc ?? []) === 0;
        });
    }

    public function test_blocked_email_is_rejected_for_non_stripe_orders(): void
    {
        [$shop, $product] = $this->createCatalog('abuse-blocked-shop.test');

        AbuseUserEmail::query()->create([
            'shop_id' => $shop->id,
            'email' => 'blocked.user@example.com',
            'non_stripe_order_count' => 14,
            'last_alert_order_count' => 14,
            'is_blocked' => true,
            'blocked_at' => now(),
        ]);

        /** @var OrderService $orderService */
        $orderService = $this->app->make(OrderService::class);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('temporarily blocked');

        $orderService->createOrder($shop, [
            'customer_name' => 'Blocked User',
            'customer_email' => 'blocked.user@example.com',
            'customer_phone' => '+3211111111',
            'pickup_date' => now()->addDays(10)->toDateString(),
            'pickup_time' => '10:00',
            'payment_mode' => 'normal',
            'items' => [
                [
                    'product_id' => (string) $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);
    }

    public function test_blocked_email_check_is_skipped_for_stripe_payment_mode(): void
    {
        [$shop] = $this->createCatalog('abuse-stripe-skip-shop.test');

        AbuseUserEmail::query()->create([
            'shop_id' => $shop->id,
            'email' => 'blocked.user@example.com',
            'non_stripe_order_count' => 20,
            'last_alert_order_count' => 20,
            'is_blocked' => true,
            'blocked_at' => now(),
        ]);

        /** @var AbuseUserEmailService $abuseUserEmailService */
        $abuseUserEmailService = $this->app->make(AbuseUserEmailService::class);

        $abuseUserEmailService->assertEmailAllowedForOrder(
            $shop,
            'blocked.user@example.com',
            AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE
        );

        $this->assertTrue(true);
    }

    public function test_alert_is_sent_only_once_even_when_order_count_keeps_increasing(): void
    {
        Mail::fake();

        [$shop, $product] = $this->createCatalog('abuse-once-alert-shop.test');
        User::query()->create([
            'name' => 'Shop Admin',
            'email' => 'once-alert-admin@example.com',
            'password' => 'password123',
            'role' => Constants::USER_TYPE_SHOP_ADMIN,
            'shop_id' => $shop->id,
        ]);

        /** @var OrderService $orderService */
        $orderService = $this->app->make(OrderService::class);

        for ($i = 1; $i <= 25; $i++) {
            $orderService->createOrder($shop, [
                'customer_name' => 'Repeated User',
                'customer_email' => 'single.alert@example.com',
                'customer_phone' => '+3200000000',
                'pickup_date' => now()->addDays(10)->toDateString(),
                'pickup_time' => '10:00',
                'payment_mode' => 'normal',
                'items' => [
                    [
                        'product_id' => (string) $product->id,
                        'quantity' => 1,
                    ],
                ],
            ]);
        }

        Mail::assertSent(AbuseUserEmailAlertMail::class, 1);
    }

    public function test_abuse_feature_can_be_disabled_from_config(): void
    {
        Mail::fake();
        config(['services.order_abuse.enabled' => false]);

        [$shop, $product] = $this->createCatalog('abuse-alert-disabled-shop.test');
        User::query()->create([
            'name' => 'Shop Admin',
            'email' => 'disabled-alert-admin@example.com',
            'password' => 'password123',
            'role' => Constants::USER_TYPE_SHOP_ADMIN,
            'shop_id' => $shop->id,
        ]);

        /** @var OrderService $orderService */
        $orderService = $this->app->make(OrderService::class);

        for ($i = 1; $i <= 11; $i++) {
            $orderService->createOrder($shop, [
                'customer_name' => 'Repeated User',
                'customer_email' => 'disabled.alert@example.com',
                'customer_phone' => '+3200000000',
                'pickup_date' => now()->addDays(10)->toDateString(),
                'pickup_time' => '10:00',
                'payment_mode' => 'normal',
                'items' => [
                    [
                        'product_id' => (string) $product->id,
                        'quantity' => 1,
                    ],
                ],
            ]);
        }

        $entry = AbuseUserEmail::query()
            ->where('shop_id', $shop->id)
            ->where('email', 'disabled.alert@example.com')
            ->first();

        $this->assertNull($entry);
        Mail::assertNothingSent();
    }

    public function test_blocked_email_is_ignored_when_abuse_feature_is_disabled(): void
    {
        config(['services.order_abuse.enabled' => false]);

        [$shop, $product] = $this->createCatalog('abuse-feature-off-blocked-shop.test');

        AbuseUserEmail::query()->create([
            'shop_id' => $shop->id,
            'email' => 'blocked.feature.off@example.com',
            'non_stripe_order_count' => 99,
            'last_alert_order_count' => 99,
            'is_blocked' => true,
            'blocked_at' => now(),
        ]);

        /** @var OrderService $orderService */
        $orderService = $this->app->make(OrderService::class);

        $response = $orderService->createOrder($shop, [
            'customer_name' => 'Feature Off User',
            'customer_email' => 'blocked.feature.off@example.com',
            'customer_phone' => '+3211111111',
            'pickup_date' => now()->addDays(10)->toDateString(),
            'pickup_time' => '10:00',
            'payment_mode' => 'normal',
            'items' => [
                [
                    'product_id' => (string) $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->assertNotEmpty($response['order_number'] ?? null);
    }

    /**
     * @return array{0: Shop, 1: Product}
     */
    private function createCatalog(string $domainHost): array
    {
        $shop = Shop::query()->create([
            'name' => 'Abuse Test Shop',
            'email' => 'shop@example.com',
            'is_active' => true,
            'domain_host' => $domainHost,
            'domain_url' => 'https://' . $domainHost,
        ]);

        AppSetting::query()->create([
            'shop_id' => $shop->id,
            'key' => AppSettingKeys::SHOP_PAYMENT_MODE,
            'value' => AppSettingKeys::SHOP_PAYMENT_MODE_NORMAL,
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
