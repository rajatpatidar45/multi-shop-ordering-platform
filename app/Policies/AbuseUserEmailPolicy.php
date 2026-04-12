<?php

namespace App\Policies;

use App\Models\AbuseUserEmail;
use App\Models\User;
use App\Utils\Constants;

class AbuseUserEmailPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            Constants::USER_TYPE_SUPER_ADMIN,
            Constants::USER_TYPE_SHOP_ADMIN,
        ], true);
    }

    public function view(User $user, AbuseUserEmail $abuseUserEmail): bool
    {
        return $user->role === Constants::USER_TYPE_SUPER_ADMIN
            || ($user->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $user->shop_id === (int) $abuseUserEmail->shop_id);
    }

    public function update(User $user, AbuseUserEmail $abuseUserEmail): bool
    {
        return $this->view($user, $abuseUserEmail);
    }
}
