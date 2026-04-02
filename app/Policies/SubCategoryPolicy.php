<?php

namespace App\Policies;

use App\Models\SubCategory;
use App\Models\User;
use App\Utils\Constants;

class SubCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            Constants::USER_TYPE_SUPER_ADMIN,
            Constants::USER_TYPE_SHOP_ADMIN,
        ], true);
    }

    public function view(User $user, SubCategory $subCategory): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN
            || ($user->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $user->shop_id === (int) $subCategory->shop_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, SubCategory $subCategory): bool
    {
        return $this->view($user, $subCategory);
    }

    public function delete(User $user, SubCategory $subCategory): bool
    {
        return $this->view($user, $subCategory);
    }
}
