<?php

namespace App\Policies;

use App\Enums\UserPermission;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SalePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(UserPermission::ViewSales);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Sale $sale): bool|Response
    {
        if (! $user->hasPermission(UserPermission::ViewSales)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isCashier() && (int) $user->store_id === (int) $sale->store_id
            ? true
            : Response::denyAsNotFound();
    }
}
