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
            'pickup_date' => '2026-04-20',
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
            'pickup_date' => '2026-04-20',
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
            'pickup_date' => '2026-04-20',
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
