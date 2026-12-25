<?php

namespace App\Policies;

use App\Enums\UserPermission;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(UserPermission::ManageOrders);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->hasPermission(UserPermission::ManageOrders);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->hasPermission(UserPermission::ManageOrders);
    }
}
