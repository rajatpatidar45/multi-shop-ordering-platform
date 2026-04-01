<?php

namespace App\Repositories;

use App\Interfaces\OrderRepositoryInterface;
use App\Models\Order;

class OrderRepository implements OrderRepositoryInterface
{
    public function create(array $attributes): Order
    {
        return Order::query()->create($attributes);
    }

    public function updateTotalPrice(Order $order, float $totalPrice): Order
    {
        $order->update([
            'total_price' => round($totalPrice, 2),
        ]);

        return $order->refresh();
    }
}
