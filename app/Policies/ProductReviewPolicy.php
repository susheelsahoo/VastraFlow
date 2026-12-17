<?php

namespace App\Policies;

use App\Enums\UserPermission;
use App\Models\ProductReview;
use App\Models\User;

class ProductReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(UserPermission::ViewCatalogue);
    }

    public function update(User $user, ProductReview $review): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue);
    }

    public function delete(User $user, ProductReview $review): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue);
    }
}
