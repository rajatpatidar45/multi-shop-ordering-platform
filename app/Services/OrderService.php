<?php

namespace App\Services;

use App\ApiId;
use App\Interfaces\OrderItemRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionValue;
use App\Models\Shop;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly OrderItemRepositoryInterface $orderItemRepository
    ) {
    }

    public function createOrder(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $shopId = $this->decryptId($payload['shop_id'], 'Invalid shop id.');
            $shop = Shop::query()->find($shopId);

            if (! $shop) {
                throw new NotFoundHttpException('Shop not found.');
            }

            $order = $this->orderRepository->create([
                'shop_id' => $shop->id,
                'order_number' => $this->generateOrderNumber(),
                'customer_name' => $payload['customer_name'],
                'customer_email' => $payload['customer_email'],
                'customer_phone' => $payload['customer_phone'],
                'pickup_info' => $payload['pickup_info'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'total_price' => 0,
                'status' => 'pending',
            ]);

            $grandTotal = 0.0;

            foreach ($payload['items'] as $itemPayload) {
                $product = $this->resolveProduct($shop->id, $itemPayload['product_id']);
                $selectedOptions = $this->mapSelectedOptions($product, $itemPayload['options'] ?? []);
                $quantity = max((int) $itemPayload['quantity'], 1);
                $lineTotal = $this->calculateLineTotal($product, $quantity, $selectedOptions);

                $orderItem = $this->orderItemRepository->create($order, $product, [
                    'product_name_snapshot' => $product->name,
                    'base_price' => (float) $product->price,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ]);

                foreach ($selectedOptions as $option) {
                    $this->orderItemRepository->createOption($orderItem, $option);
                }

                $grandTotal += $lineTotal;
            }

            $order = $this->orderRepository->updateTotalPrice($order, $grandTotal);
            $order->load('items.options');

            return $this->formatOrderResponse($order);
        });
    }

    private function resolveProduct(int $shopId, string $encryptedProductId): Product
    {
        $productId = $this->decryptId($encryptedProductId, 'Invalid product id.');

        $product = Product::query()
            ->with(['optionGroups.values'])
            ->where('shop_id', $shopId)
            ->find($productId);

        if (! $product || ! $product->is_active) {
            throw new RuntimeException('One or more products are invalid for this shop.');
        }

        return $product;
    }

    private function mapSelectedOptions(Product $product, array $requestedOptions): array
    {
        $groupMap = $product->optionGroups->keyBy('id');
        $preparedOptions = [];

        foreach ($requestedOptions as $requestedOption) {
            $groupId = $this->decryptId($requestedOption['option_group_id'] ?? null, 'Invalid option group id.');
            /** @var ProductOptionGroup|null $group */
            $group = $groupMap->get($groupId);

            if (! $group) {
                throw new RuntimeException('Selected option group does not belong to the product.');
            }

            $valueName = null;
            $textValue = $requestedOption['text_value'] ?? null;
            $priceImpact = 0.0;

            if (! empty($requestedOption['option_value_id'])) {
                $valueId = $this->decryptId($requestedOption['option_value_id'], 'Invalid option value id.');
                /** @var ProductOptionValue|null $value */
                $value = $group->values->firstWhere('id', $valueId);

                if (! $value) {
                    throw new RuntimeException('Selected option value does not belong to the option group.');
                }

                $valueName = $value->name;
                $priceImpact = (float) $value->price_impact;
            }

            $preparedOptions[] = [
                'option_group_name_snapshot' => $group->name,
                'option_value_name_snapshot' => $valueName,
                'text_value' => $textValue,
                'price_impact' => round($priceImpact, 2),
            ];
        }

        return $preparedOptions;
    }

    private function calculateLineTotal(Product $product, int $quantity, array $selectedOptions): float
    {
        $optionsTotal = array_sum(array_map(
            fn (array $option): float => (float) ($option['price_impact'] ?? 0),
            $selectedOptions
        ));

        return round((((float) $product->price) + $optionsTotal) * max($quantity, 1), 2);
    }

    private function formatOrderResponse(Order $order): array
    {
        return [
            // 'id' => ApiId::encode($order->id),
            'order_number' => $order->order_number,
            // 'status' => $order->status,
            // 'total_price' => $order->total_price,
            // 'customer_name' => $order->customer_name,
            // 'customer_email' => $order->customer_email,
            // 'customer_phone' => $order->customer_phone,
            // 'pickup_info' => $order->pickup_info,
            // 'notes' => $order->notes,
            // 'items' => $order->items->map(function ($item) {
            //     return [
            //         'id' => ApiId::encode($item->id),
            //         'product_name' => $item->product_name_snapshot,
            //         'base_price' => $item->base_price,
            //         'quantity' => $item->quantity,
            //         'line_total' => $item->line_total,
            //         'options' => $item->options->map(function ($option) {
            //             return [
            //                 'id' => ApiId::encode($option->id),
            //                 'option_group_name' => $option->option_group_name_snapshot,
            //                 'option_value_name' => $option->option_value_name_snapshot,
            //                 'text_value' => $option->text_value,
            //                 'price_impact' => $option->price_impact,
            //             ];
            //         })->values(),
            //     ];
            // })->values(),
        ];
    }

    private function decryptId(?string $value, string $message): int
    {
        return ApiId::decode($value, $message);
    }

    private function generateOrderNumber(): string
    {
        do {
            $orderNumber = strtoupper(uniqid('ORD_'));
        } while (Order::query()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }
}
