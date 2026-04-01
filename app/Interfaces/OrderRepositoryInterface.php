<?php

namespace App\Interfaces;

use App\Models\Order;

interface OrderRepositoryInterface
{
    public function create(array $attributes): Order;

    public function updateTotalPrice(Order $order, float $totalPrice): Order;
}
