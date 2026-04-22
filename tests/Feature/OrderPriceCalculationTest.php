<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionValue;
use App\Models\Shop;
use App\Models\SubCategory;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderPriceCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['api.encrypt_ids' => false]);
        Queue::fake();
    }

    public function test_order_service_calculates_total_in_cents_with_options_and_quantity(): void
    {
        $pickupDate = now()->addDays(10)->toDateString();

        [$shop, $product, $optionGroups] = $this->createCatalog(
            domainHost: 'shop-price-service.test',
            productPrice: '12.34',
            optionValuesByGroup: [
                'checkbox' => ['1.11', '2.22'],
                'radio' => ['0.33', '0.44'],
            ]
        );

        /** @var OrderService $service */
        $service = $this->app->make(OrderService::class);

        $payload = [
            'customer_name' => 'Price Test',
            'customer_email' => 'price.test@gmail.com',
            'customer_phone' => '+3212345678',
            'pickup_date' => $pickupDate,
            'pickup_time' => '10:00',
            'notes' => 'price test',
            'payment_mode' => 'normal',
            'items' => [
                [
                    'product_id' => (string) $product->id,
                    'quantity' => 3,
                    'options' => [
                        [
                            'option_group_id' => (string) $optionGroups['checkbox']->id,
                            'option_value_id' => (string) $optionGroups['checkbox']->values[0]->id, // 1.11
                        ],
                        [
                            'option_group_id' => (string) $optionGroups['radio']->id,
                            'option_value_id' => (string) $optionGroups['radio']->values[0]->id, // 0.33
                        ],
                    ],
                ],
            ],
        ];

        $response = $service->createOrder($shop, $payload);
        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $response['order_number'])
            ->with(['items.options'])
            ->firstOrFail();

        // (12.34 + 1.11 + 0.33) * 3 = 41.34
        $this->assertSame(41.34, (float) $order->total_price);
        $this->assertCount(1, $order->items);
        $this->assertSame(41.34, (float) $order->items->first()->line_total);
    }

    public function test_duplicate_same_option_value_in_payload_is_not_double_charged(): void
    {
        $pickupDate = now()->addDays(10)->toDateString();

        [$shop, $product, $optionGroups] = $this->createCatalog(
            domainHost: 'shop-duplicate-option.test',
            productPrice: '10.00',
            optionValuesByGroup: [
                'checkbox' => ['0.99'],
            ]
        );

        /** @var OrderService $service */
        $service = $this->app->make(OrderService::class);

        $valueId = (string) $optionGroups['checkbox']->values[0]->id;

        $payload = [
            'customer_name' => 'Duplicate Option Test',
            'customer_email' => 'duplicate.option@gmail.com',
            'customer_phone' => '+3211111111',
            'pickup_date' => $pickupDate,
            'pickup_time' => '10:00',
            'payment_mode' => 'normal',
            'items' => [
                [
                    'product_id' => (string) $product->id,
                    'quantity' => 2,
                    'options' => [
                        [
                            'option_group_id' => (string) $optionGroups['checkbox']->id,
                            'option_value_id' => $valueId,
                        ],
                        [
                            'option_group_id' => (string) $optionGroups['checkbox']->id,
                            'option_value_id' => $valueId,
                        ],
                    ],
                ],
            ],
        ];

        $response = $service->createOrder($shop, $payload);
        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $response['order_number'])
            ->with(['items.options'])
            ->firstOrFail();

        // Expected once per unit: (10.00 + 0.99) * 2 = 21.98
        $this->assertSame(21.98, (float) $order->total_price);
        $this->assertSame(1, $order->items->first()->options->count());
    }

    public function test_api_order_endpoint_persists_exact_two_decimal_totals(): void
    {
        $pickupDate = now()->addDays(10)->toDateString();

        [$shop, $product, $optionGroups] = $this->createCatalog(
            domainHost: 'shop-api-order.test',
            productPrice: '10.10',
            optionValuesByGroup: [
                'checkbox' => ['0.10'],
                'radio' => ['0.20'],
            ]
        );

        $payload = [
            'customer_name' => 'API Price Test',
            'customer_email' => 'api.price.test@gmail.com',
            'customer_phone' => '+3222222222',
            'pickup_date' => $pickupDate,
            'pickup_time' => '09:30',
            'notes' => 'api flow',
            'payment_mode' => 'normal',
            'hp_field' => '',
            'hp_started_at' => (int) (microtime(true) * 1000) - 2000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 3,
                    'options' => [
                        [
                            'option_group_id' => $optionGroups['checkbox']->id,
                            'option_value_id' => $optionGroups['checkbox']->values[0]->id,
                        ],
                        [
                            'option_group_id' => $optionGroups['radio']->id,
                            'option_value_id' => $optionGroups['radio']->values[0]->id,
                        ],
                    ],
                ],
            ],
        ];

        $response = $this
            ->withHeader('Host', $shop->domain_host)
            ->postJson('http://' . $shop->domain_host . '/api/order', $payload);

        $response->assertCreated();
        $orderNumber = (string) $response->json('data.order_number');
        $this->assertNotSame('', $orderNumber);

        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $orderNumber)
            ->with('items')
            ->firstOrFail();

        // (10.10 + 0.10 + 0.20) * 3 = 31.20
        $this->assertSame(31.20, (float) $order->total_price);
        $this->assertSame(31.20, (float) $order->items->first()->line_total);
    }

    public function test_api_order_endpoint_rejects_pickup_date_outside_product_pickup_window(): void
    {
        $windowStart = now()->addDays(10)->toDateString();
        $windowEnd = now()->addDays(12)->toDateString();
        $outsideDate = now()->addDays(20)->toDateString();

        [$shop, $product] = $this->createCatalog(
            domainHost: 'shop-pickup-window.test',
            productPrice: '10.10',
            optionValuesByGroup: []
        );

        $product->update([
            'pickup_start_date' => $windowStart,
            'pickup_end_date' => $windowEnd,
        ]);

        $payload = [
            'customer_name' => 'Pickup Window Test',
            'customer_email' => 'pickup.window.test@gmail.com',
            'customer_phone' => '+3233333333',
            'pickup_date' => $outsideDate,
            'pickup_time' => '11:00',
            'notes' => 'outside pickup window',
            'payment_mode' => 'normal',
            'hp_field' => '',
            'hp_started_at' => (int) (microtime(true) * 1000) - 2000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'options' => [],
                ],
            ],
        ];

        $response = $this
            ->withHeader('Host', $shop->domain_host)
            ->postJson('http://' . $shop->domain_host . '/api/order', $payload);

        $response->assertStatus(422);
        $this->assertFalse((bool) $response->json('success'));
        $this->assertStringContainsString(
            'Selected pickup date is not available',
            (string) $response->json('message')
        );

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_api_order_endpoint_allows_sale_pickup_after_two_days_from_window_start(): void
    {
        [$shop, $product] = $this->createCatalog(
            domainHost: 'shop-sale-lead-day.test',
            productPrice: '9.99',
            optionValuesByGroup: []
        );

        $windowStart = now()->toDateString();
        $windowEnd = now()->addDays(5)->toDateString();
        $pickupDate = now()->addDays(2)->toDateString();
        $product->update([
            'pickup_start_date' => $windowStart,
            'pickup_end_date' => $windowEnd,
        ]);

        $payload = [
            'customer_name' => 'Sale Lead Day Test',
            'customer_email' => 'sale.lead.day.test@gmail.com',
            'customer_phone' => '+3244444444',
            'pickup_date' => $pickupDate,
            'pickup_time' => '10:30',
            'payment_mode' => 'normal',
            'hp_field' => '',
            'hp_started_at' => (int) (microtime(true) * 1000) - 2000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'options' => [],
                ],
            ],
        ];

        $response = $this
            ->withHeader('Host', $shop->domain_host)
            ->postJson('http://' . $shop->domain_host . '/api/order', $payload);

        $response->assertCreated();
        $this->assertTrue((bool) $response->json('success'));
    }

    public function test_api_order_endpoint_rejects_sale_pickup_before_two_days_from_window_start(): void
    {
        [$shop, $product] = $this->createCatalog(
            domainHost: 'shop-sale-two-day-rule.test',
            productPrice: '9.99',
            optionValuesByGroup: []
        );

        $windowStart = now()->toDateString();
        $windowEnd = now()->addDays(5)->toDateString();
        $pickupDate = now()->addDay()->toDateString();
        $product->update([
            'pickup_start_date' => $windowStart,
            'pickup_end_date' => $windowEnd,
        ]);

        $payload = [
            'customer_name' => 'Sale Two Day Rule Test',
            'customer_email' => 'sale.two.day.rule@gmail.com',
            'customer_phone' => '+3277777777',
            'pickup_date' => $pickupDate,
            'pickup_time' => '10:30',
            'payment_mode' => 'normal',
            'hp_field' => '',
            'hp_started_at' => (int) (microtime(true) * 1000) - 2000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'options' => [],
                ],
            ],
        ];

        $response = $this
            ->withHeader('Host', $shop->domain_host)
            ->postJson('http://' . $shop->domain_host . '/api/order', $payload);

        $response->assertStatus(422);
        $this->assertFalse((bool) $response->json('success'));
        $this->assertStringContainsString(
            'Selected pickup date is not available',
            (string) $response->json('message')
        );
    }

    public function test_api_order_endpoint_allows_same_day_rent_start_and_end_dates(): void
    {
        [$shop, $product] = $this->createCatalog(
            domainHost: 'shop-rent-same-day.test',
            productPrice: '25.00',
            optionValuesByGroup: []
        );

        $product->update([
            'product_type' => Product::TYPE_RENT,
            'stock_quantity' => 5,
        ]);

        $today = now()->toDateString();

        $payload = [
            'customer_name' => 'Rent Same Day Test',
            'customer_email' => 'rent.same.day.test@gmail.com',
            'customer_phone' => '+3255555555',
            'rent_start_date' => $today,
            'rent_end_date' => $today,
            'payment_mode' => 'normal',
            'hp_field' => '',
            'hp_started_at' => (int) (microtime(true) * 1000) - 2000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'options' => [],
                ],
            ],
        ];

        $response = $this
            ->withHeader('Host', $shop->domain_host)
            ->postJson('http://' . $shop->domain_host . '/api/order', $payload);

        $response->assertCreated();
        $this->assertTrue((bool) $response->json('success'));

        $orderNumber = (string) $response->json('data.order_number');
        $order = Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_number', $orderNumber)
            ->with('items')
            ->firstOrFail();

        $this->assertCount(1, $order->items);
        $this->assertSame($today, (string) $order->items->first()->rent_start_date?->toDateString());
        $this->assertSame($today, (string) $order->items->first()->rent_end_date?->toDateString());
    }

    public function test_api_order_endpoint_rejects_rent_period_outside_product_window(): void
    {
        [$shop, $product] = $this->createCatalog(
            domainHost: 'shop-rent-window.test',
            productPrice: '25.00',
            optionValuesByGroup: []
        );

        $product->update([
            'product_type' => Product::TYPE_RENT,
            'stock_quantity' => 5,
            'pickup_start_date' => now()->addDays(5)->toDateString(),
            'pickup_end_date' => now()->addDays(8)->toDateString(),
        ]);

        $outsideDate = now()->addDays(12)->toDateString();

        $payload = [
            'customer_name' => 'Rent Window Test',
            'customer_email' => 'rent.window.test@gmail.com',
            'customer_phone' => '+3266666666',
            'rent_start_date' => $outsideDate,
            'rent_end_date' => $outsideDate,
            'payment_mode' => 'normal',
            'hp_field' => '',
            'hp_started_at' => (int) (microtime(true) * 1000) - 2000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'options' => [],
                ],
            ],
        ];

        $response = $this
            ->withHeader('Host', $shop->domain_host)
            ->postJson('http://' . $shop->domain_host . '/api/order', $payload);

        $response->assertStatus(422);
        $this->assertFalse((bool) $response->json('success'));
        $this->assertStringContainsString(
            'Selected rental period is not available',
            (string) $response->json('message')
        );
    }

    /**
     * @return array{0: Shop, 1: Product, 2: array<string, ProductOptionGroup>}
     */
    private function createCatalog(string $domainHost, string $productPrice, array $optionValuesByGroup): array
    {
        $shop = Shop::query()->create([
            'name' => 'Price Test Shop',
            'email' => 'shop@example.com',
            'is_active' => true,
            'domain_host' => $domainHost,
            'domain_url' => 'https://' . $domainHost,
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
            'price' => $productPrice,
            'is_active' => true,
        ]);

        $groups = [];

        foreach ($optionValuesByGroup as $groupType => $values) {
            $group = ProductOptionGroup::query()->create([
                'shop_id' => $shop->id,
                'product_id' => $product->id,
                'name' => ucfirst((string) $groupType) . ' options',
                'type' => (string) $groupType,
                'is_required' => false,
                'sort_order' => 0,
            ]);

            foreach ($values as $index => $valuePrice) {
                ProductOptionValue::query()->create([
                    'shop_id' => $shop->id,
                    'option_group_id' => $group->id,
                    'name' => 'Option ' . ($index + 1),
                    'price_impact' => $valuePrice,
                    'sort_order' => $index,
                ]);
            }

            $groups[(string) $groupType] = $group->fresh('values');
        }

        return [$shop, $product, $groups];
    }
}
