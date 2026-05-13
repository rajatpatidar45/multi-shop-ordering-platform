<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\Product;
use App\Models\Shop;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrderSeeder extends Seeder
{
    /**
     * Seed realistic demo orders so admin dashboards and order screens have data.
     */
    public function run(): void
    {
        $hasPickupDate = Schema::hasColumn('orders', 'pickup_date');
        $hasPickupTime = Schema::hasColumn('orders', 'pickup_time');

        $customerNames = [
            'Emma Johnson',
            'Noah Smith',
            'Sophia Brown',
            'Liam Davis',
            'Olivia Wilson',
            'Mason Clark',
            'Ava Lewis',
            'Ethan Walker',
            'Mila Hall',
            'Lucas Allen',
        ];

        $pickupLocations = [
            'Customer service desk',
            'Front pickup counter',
            'Main checkout desk',
        ];

        $statuses = ['pending', 'confirmed', 'processing', 'completed', 'cancelled'];
        $now = Carbon::now();

        $shops = Shop::query()->select(['id'])->get();

        foreach ($shops as $shop) {
            $products = Product::query()
                ->where('shop_id', (int) $shop->id)
                ->where('is_active', true)
                ->with(['optionGroups.values'])
                ->get()
                ->values();

            if ($products->isEmpty()) {
                continue;
            }

            $orderPrefix = sprintf('ORD_DEMO_S%02d_', (int) $shop->id);

            // Clean only demo orders for this shop so reruns stay deterministic.
            Order::query()
                ->where('shop_id', (int) $shop->id)
                ->where('order_number', 'like', $orderPrefix . '%')
                ->delete();

            for ($index = 1; $index <= 12; $index++) {
                $customerName = $customerNames[($index + (int) $shop->id) % count($customerNames)];
                $customerEmail = strtolower(str_replace(' ', '.', $customerName)) . '+s' . $shop->id . $index . '@example.com';
                $customerPhone = '+32 4' . str_pad((string) (((int) $shop->id * 1000000) + ($index * 4321)), 8, '0', STR_PAD_LEFT);
                if ($index <= 4) {
                    $todayStatuses = ['pending', 'confirmed', 'processing', 'completed'];
                    $status = $todayStatuses[$index - 1];
                    $createdAt = $now->copy()->startOfDay()->addHours(9 + $index)->addMinutes(($index * 9) % 60);
                } else {
                    $status = $statuses[($index - 1) % count($statuses)];
                    $createdAt = $now->copy()->subDays(($index + ((int) $shop->id % 4)) % 14)->setTime(8 + ($index % 10), ($index * 7) % 60);
                }
                $pickupAt = $createdAt->copy()->addDay()->setTime(10 + ($index % 8), ($index * 11) % 60);
                $pickupDate = $pickupAt->format('Y-m-d');
                $pickupTime = $pickupAt->format('h:i A');
                $pickupLocation = $pickupLocations[($index + (int) $shop->id) % count($pickupLocations)];
                $pickupInfo = $pickupDate . ' ' . $pickupTime . ' | ' . $pickupLocation;
                $notes = $index % 3 === 0 ? 'Please keep the order ready at pickup desk.' : null;
                $orderNumber = $orderPrefix . str_pad((string) $index, 4, '0', STR_PAD_LEFT);

                $orderData = [
                    'shop_id' => (int) $shop->id,
                    'order_number' => $orderNumber,
                    'customer_name' => $customerName,
                    'customer_email' => $customerEmail,
                    'customer_phone' => $customerPhone,
                    'pickup_info' => $pickupInfo,
                    'notes' => $notes,
                    'total_price' => 0,
                    'status' => $status,
                ];

                if ($hasPickupDate) {
                    $orderData['pickup_date'] = $pickupDate;
                }

                if ($hasPickupTime) {
                    $orderData['pickup_time'] = $pickupTime;
                }

                $order = Order::query()->create($orderData);

                $itemsCount = 1 + ($index % 2);
                $orderTotalCents = 0;

                for ($itemIndex = 0; $itemIndex < $itemsCount; $itemIndex++) {
                    $product = $products[($index + $itemIndex) % $products->count()];
                    $quantity = 1 + (($index + $itemIndex) % 3);
                    $basePrice = round((float) $product->price, 2);

                    $orderItem = OrderItem::query()->create([
                        'order_id' => (int) $order->id,
                        'product_id' => (int) $product->id,
                        'product_name_snapshot' => (string) $product->name,
                        'base_price' => $basePrice,
                        'quantity' => $quantity,
                        'line_total' => 0,
                    ]);

                    $extrasPerUnit = 0.0;

                    foreach ($product->optionGroups as $groupIndex => $group) {
                        $values = $group->values->values();
                        if ($values->isEmpty()) {
                            continue;
                        }

                        $type = strtolower((string) $group->type);
                        $required = (bool) $group->is_required;
                        $shouldSelect = $required || ((($index + $itemIndex + $groupIndex) % 3) === 0);

                        if (! $shouldSelect) {
                            continue;
                        }

                        $selectCount = $type === 'checkbox' ? min(2, $values->count()) : 1;

                        for ($choice = 0; $choice < $selectCount; $choice++) {
                            $value = $values[($index + $itemIndex + $groupIndex + $choice) % $values->count()];
                            $priceImpact = round((float) $value->price_impact, 2);

                            OrderItemOption::query()->create([
                                'order_item_id' => (int) $orderItem->id,
                                'option_group_name_snapshot' => (string) $group->name,
                                'option_value_name_snapshot' => (string) $value->name,
                                'text_value' => null,
                                'price_impact' => $priceImpact,
                            ]);

                            $extrasPerUnit += $priceImpact;
                        }
                    }

                    $lineTotal = round(($basePrice + $extrasPerUnit) * $quantity, 2);
                    $orderItem->update(['line_total' => $lineTotal]);
                    $orderTotalCents += (int) round($lineTotal * 100);
                }

                $orderTotal = round($orderTotalCents / 100, 2);
                $order->update([
                    'total_price' => $orderTotal,
                ]);

                // Set order timestamps spread across last days for dashboard metrics.
                DB::table('orders')
                    ->where('id', (int) $order->id)
                    ->update([
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt->copy()->addMinutes(5),
                    ]);
            }
        }
    }
}
