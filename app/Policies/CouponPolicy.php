<?php

namespace App\Policies;

use App\Enums\UserPermission;
use App\Models\Coupon;
use App\Models\User;

class CouponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(UserPermission::ViewCatalogue);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue);
    }

    public function update(User $user, Coupon $coupon): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue);
    }

    public function delete(User $user, Coupon $coupon): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue);
    }
}
