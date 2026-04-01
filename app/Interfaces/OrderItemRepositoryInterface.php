<?php

namespace App\Interfaces;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

interface OrderItemRepositoryInterface
{
    public function create(Order $order, Product $product, array $attributes): OrderItem;

    public function createOption(OrderItem $orderItem, array $attributes): void;
}
