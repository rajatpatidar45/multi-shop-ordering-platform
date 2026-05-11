<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Utils\Constants;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            Constants::USER_TYPE_SUPER_ADMIN,
            Constants::USER_TYPE_SHOP_ADMIN,
        ], true);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN
            || ($user->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $user->shop_id === (int) $order->shop_id);
    }

    public function update(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }

    public function delete(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }
}
