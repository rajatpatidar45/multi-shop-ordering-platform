<?php

namespace App\Repositories;

use App\Interfaces\OrderItemRepositoryInterface;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\Product;

class OrderItemRepository implements OrderItemRepositoryInterface
{
    public function create(Order $order, Product $product, array $attributes): OrderItem
    {
        return OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $attributes['product_name_snapshot'],
            'product_type_snapshot' => $attributes['product_type_snapshot'] ?? Product::TYPE_SALE,
            'base_price' => $attributes['base_price'],
            'quantity' => $attributes['quantity'],
            'rent_start_date' => $attributes['rent_start_date'] ?? null,
            'rent_end_date' => $attributes['rent_end_date'] ?? null,
            'line_total' => $attributes['line_total'],
        ]);
    }

    public function createOption(OrderItem $orderItem, array $attributes): void
    {
        OrderItemOption::query()->create([
            'order_item_id' => $orderItem->id,
            'option_group_name_snapshot' => $attributes['option_group_name_snapshot'],
            'option_value_name_snapshot' => $attributes['option_value_name_snapshot'],
            'text_value' => $attributes['text_value'],
            'price_impact' => $attributes['price_impact'],
        ]);
    }
}
