<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\BlockedEmailVerification;
use App\Models\Category;
use App\Models\FakeEmailDomain;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\SubCategory;
use App\Models\ValidationMessage;
use App\Models\WhitelistMail;
use App\Services\OrderEmailVerificationService;
use App\Services\OrderService;
use App\Utils\AppSettingKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class OrderEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['api.encrypt_ids' => false]);
        config(['services.order_abuse.enabled' => false]);
    }

    public function test_whitelisted_email_skips_domain_and_abstract_checks(): void
    {
        $shop = $this->createShop('whitelist-test-shop.test');
        WhitelistMail::query()->create(['email' => 'allowed@tempmail.com']);
        FakeEmailDomain::query()->create(['domain' => 'tempmail.com', 'is_active' => true]);

        Http::fake([
            '*' => Http::response([
                'is_disposable_email' => ['value' => true],
                'is_valid_format' => ['value' => true],
            ], 200),
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);
        $result = $service->verifyForOrder($shop, '  Allowed@TempMail.com  ', 'normal');

        $this->assertSame('allowed@tempmail.com', $result['normalized_email']);
        $this->assertFalse($result['is_mail_verified_failed']);
        $this->assertSame(0, BlockedEmailVerification::query()->count());
        Http::assertNothingSent();
    }

    public function test_fake_domain_email_is_rejected_before_abstract_check(): void
    {
        $shop = $this->createShop('fake-domain-test-shop.test');
        FakeEmailDomain::query()->create(['domain' => 'tempmail.com', 'is_active' => true]);
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => false,
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);

        try {
            $service->verifyForOrder($shop, 'user@tempmail.com', 'normal');
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Temporary or disposable email addresses are not allowed.', $exception->getMessage());
        }

        $this->assertDatabaseHas('blocked_email_verifications', [
            'shop_id' => $shop->id,
            'email' => 'user@tempmail.com',
            'domain' => 'tempmail.com',
            'source' => 'fake_domain_table',
            'reason' => 'domain_in_fake_table',
        ]);
    }

    public function test_custom_admin_disposable_message_is_used_for_fake_domain_rejection(): void
    {
        $shop = $this->createShop('fake-domain-custom-message-shop.test');
        FakeEmailDomain::query()->create(['domain' => 'tempmail.com', 'is_active' => true]);
        ValidationMessage::query()->updateOrCreate([
            'field_rule' => 'abstract_email.disposable',
        ], [
            'field' => 'abstract_email',
            'rule' => 'disposable',
            'message' => 'Custom disposable email message from admin.',
            'original_message' => 'Temporary or disposable email addresses are not allowed.',
            'pages' => 'checkout',
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);

        try {
            $service->verifyForOrder($shop, 'user@tempmail.com', 'normal');
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Custom disposable email message from admin.', $exception->getMessage());
        }
    }

    public function test_stripe_payment_skips_abstract_check(): void
    {
        $shop = $this->createShop('stripe-skip-abstract-shop.test');
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => false,
        ]);

        Http::fake([
            '*' => Http::response([], 500),
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);
        $result = $service->verifyForOrder($shop, 'stripe.user@example.com', AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE);

        $this->assertSame('stripe.user@example.com', $result['normalized_email']);
        $this->assertFalse($result['is_mail_verified_failed']);
        Http::assertNothingSent();
    }

    public function test_order_is_flagged_when_abstract_api_fails_and_fail_open_is_enabled(): void
    {
        [$shop, $product] = $this->createCatalog('fail-open-order-shop.test');
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => true,
        ]);

        Http::fake([
            '*' => Http::response(['error' => 'upstream failed'], 500),
        ]);

        /** @var OrderService $orderService */
        $orderService = $this->app->make(OrderService::class);
        $response = $orderService->createOrder($shop, [
            'customer_name' => 'Fail Open User',
            'customer_email' => '  FAIL.OPEN@EXAMPLE.COM ',
            'customer_phone' => '+3200000000',
            'pickup_date' => '2026-04-20',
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

        $order = Order::query()->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('fail.open@example.com', (string) $order->customer_email);
        $this->assertTrue((bool) $order->is_mail_verified_failed);
    }

    public function test_catchall_email_is_rejected_by_abstract_check(): void
    {
        $shop = $this->createShop('catchall-test-shop.test');
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => false,
        ]);

        Http::fake([
            '*' => Http::response([
                'is_disposable_email' => ['value' => false],
                'is_valid_format' => ['value' => true],
                'is_catchall_email' => ['value' => true],
            ], 200),
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);

        try {
            $service->verifyForOrder($shop, 'catchall@example.com', 'normal');
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Temporary or disposable email addresses are not allowed.', $exception->getMessage());
        }

        $this->assertDatabaseHas('blocked_email_verifications', [
            'shop_id' => $shop->id,
            'email' => 'catchall@example.com',
            'domain' => 'example.com',
            'source' => 'abstract_api',
            'reason' => 'catchall_email',
        ]);

        $this->assertDatabaseHas('blocked_mails', [
            'shop_id' => $shop->id,
            'email' => 'catchall@example.com',
            'is_active' => true,
        ]);
    }

    public function test_email_is_rejected_when_status_pushes_risky_score_to_threshold(): void
    {
        $shop = $this->createShop('status-risky-threshold-shop.test');
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => false,
        ]);

        Http::fake([
            '*' => Http::response([
                'is_disposable_email' => ['value' => false],
                'is_valid_format' => ['value' => true],
                'is_catchall_email' => ['value' => false],
                'status' => 'RISKY',
                'quality_score' => 0.2,
                'is_smtp_valid' => ['value' => false],
                'is_mx_found' => ['value' => false],
            ], 200),
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);

        try {
            $service->verifyForOrder($shop, 'risky.status@example.com', 'normal');
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Please enter a valid non-risky email address.', $exception->getMessage());
        }

        $this->assertDatabaseHas('blocked_email_verifications', [
            'shop_id' => $shop->id,
            'email' => 'risky.status@example.com',
            'domain' => 'example.com',
            'source' => 'abstract_api',
            'reason' => 'risky_email',
        ]);
    }

    public function test_custom_admin_risky_message_is_used_for_risky_email_rejection(): void
    {
        $shop = $this->createShop('status-risky-custom-message-shop.test');
        ValidationMessage::query()->updateOrCreate([
            'field_rule' => 'abstract_email.risky',
        ], [
            'field' => 'abstract_email',
            'rule' => 'risky',
            'message' => 'Custom risky email message from admin.',
            'original_message' => 'Please enter a valid non-risky email address.',
            'pages' => 'checkout',
        ]);
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => false,
        ]);

        Http::fake([
            '*' => Http::response([
                'is_disposable_email' => ['value' => false],
                'is_valid_format' => ['value' => true],
                'is_catchall_email' => ['value' => false],
                'status' => 'RISKY',
                'quality_score' => 0.2,
                'is_smtp_valid' => ['value' => false],
                'is_mx_found' => ['value' => false],
            ], 200),
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);

        try {
            $service->verifyForOrder($shop, 'risky.custom.message@example.com', 'normal');
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Custom risky email message from admin.', $exception->getMessage());
        }
    }

    public function test_email_is_allowed_when_risky_score_is_below_threshold(): void
    {
        $shop = $this->createShop('status-risky-below-threshold-shop.test');
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => false,
        ]);

        Http::fake([
            '*' => Http::response([
                'is_disposable_email' => ['value' => false],
                'is_valid_format' => ['value' => true],
                'is_catchall_email' => ['value' => false],
                'status' => 'RISKY',
                'quality_score' => 0.4,
                'is_smtp_valid' => ['value' => false],
                'is_mx_found' => ['value' => true],
            ], 200),
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);
        $result = $service->verifyForOrder($shop, 'allowed.after.score@example.com', 'normal');

        $this->assertSame('allowed.after.score@example.com', $result['normalized_email']);
        $this->assertFalse($result['is_mail_verified_failed']);
        $this->assertSame(0, BlockedEmailVerification::query()->count());
    }

    public function test_disposable_email_from_abstract_is_saved_to_blocked_mails(): void
    {
        $shop = $this->createShop('disposable-save-blocked-mail-shop.test');
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => false,
        ]);

        Http::fake([
            '*' => Http::response([
                'is_disposable_email' => ['value' => true],
                'is_valid_format' => ['value' => true],
                'is_catchall_email' => ['value' => false],
            ], 200),
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);

        try {
            $service->verifyForOrder($shop, 'new.disposable@example.com', 'normal');
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Temporary or disposable email addresses are not allowed.', $exception->getMessage());
        }

        $this->assertDatabaseHas('blocked_mails', [
            'shop_id' => $shop->id,
            'email' => 'new.disposable@example.com',
            'is_active' => true,
        ]);
    }

    public function test_abstract_api_failure_is_not_saved_to_blocked_mails(): void
    {
        $shop = $this->createShop('api-failure-no-permanent-block-shop.test');
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => false,
        ]);

        Http::fake([
            '*' => Http::response(['error' => 'service unavailable'], 500),
        ]);

        /** @var OrderEmailVerificationService $service */
        $service = $this->app->make(OrderEmailVerificationService::class);

        try {
            $service->verifyForOrder($shop, 'temporary.failure@example.com', 'normal');
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Unable to verify email address at the moment. Please try again.', $exception->getMessage());
        }

        $this->assertDatabaseHas('blocked_email_verifications', [
            'shop_id' => $shop->id,
            'email' => 'temporary.failure@example.com',
            'source' => 'abstract_api',
            'reason' => 'api_failure_http_error',
        ]);

        $this->assertDatabaseMissing('blocked_mails', [
            'shop_id' => $shop->id,
            'email' => 'temporary.failure@example.com',
        ]);
    }

    public function test_abstract_blocked_email_is_saved_even_when_create_order_throws(): void
    {
        [$shop, $product] = $this->createCatalog('abstract-block-rollback-shop.test');
        config([
            'services.abstract_email.enabled' => true,
            'services.abstract_email.api_key' => 'dummy',
            'services.abstract_email.fail_open' => false,
        ]);

        Http::fake([
            '*' => Http::response([
                'is_disposable_email' => ['value' => true],
                'is_valid_format' => ['value' => true],
                'is_catchall_email' => ['value' => false],
            ], 200),
        ]);

        /** @var OrderService $orderService */
        $orderService = $this->app->make(OrderService::class);

        try {
            $orderService->createOrder($shop, [
                'customer_name' => 'Blocked Mail User',
                'customer_email' => 'rollback.blocked@example.com',
                'customer_phone' => '+3200000000',
                'pickup_date' => '2026-04-20',
                'pickup_time' => '10:00',
                'payment_mode' => 'normal',
                'items' => [
                    [
                        'product_id' => (string) $product->id,
                        'quantity' => 1,
                    ],
                ],
            ]);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Temporary or disposable email addresses are not allowed.', $exception->getMessage());
        }

        $this->assertDatabaseHas('blocked_email_verifications', [
            'shop_id' => $shop->id,
            'email' => 'rollback.blocked@example.com',
            'source' => 'abstract_api',
            'reason' => 'disposable_email',
        ]);

        $this->assertDatabaseHas('blocked_mails', [
            'shop_id' => $shop->id,
            'email' => 'rollback.blocked@example.com',
            'is_active' => true,
        ]);
    }

    private function createShop(string $domainHost): Shop
    {
        return Shop::query()->create([
            'name' => 'Email Verify Shop',
            'email' => 'shop@example.com',
            'is_active' => true,
            'domain_host' => $domainHost,
            'domain_url' => 'https://' . $domainHost,
        ]);
    }

    /**
     * @return array{0: Shop, 1: Product}
     */
    private function createCatalog(string $domainHost): array
    {
        $shop = $this->createShop($domainHost);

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
