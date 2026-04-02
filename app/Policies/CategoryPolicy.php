<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use App\Utils\Constants;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            Constants::USER_TYPE_SUPER_ADMIN,
            Constants::USER_TYPE_SHOP_ADMIN,
        ], true);
    }

    public function view(User $user, Category $category): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN
            || ($user->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $user->shop_id === (int) $category->shop_id);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [
            Constants::USER_TYPE_SUPER_ADMIN,
            Constants::USER_TYPE_SHOP_ADMIN,
        ], true);
    }

    public function update(User $user, Category $category): bool
    {
        return $this->view($user, $category);
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->view($user, $category);
    }
}
