<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;
use App\Utils\Constants;

class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            Constants::USER_TYPE_SUPER_ADMIN,
            Constants::USER_TYPE_SHOP_ADMIN,
        ], true);
    }

    public function view(User $user, ActivityLog $activityLog): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN
            || ($user->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $user->shop_id === (int) $activityLog->shop_id);
    }
}
