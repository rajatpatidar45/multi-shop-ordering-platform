<?php

namespace App\Policies;

use App\Models\Shop;
use App\Models\User;
use App\Utils\Constants;

class ShopPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN;
    }

    public function view(User $user, Shop $shop): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN;
    }

    public function create(User $user): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN;
    }

    public function update(User $user, Shop $shop): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN;
    }

    public function delete(User $user, Shop $shop): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN;
    }
}
