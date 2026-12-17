<?php

namespace App\Policies;

use App\Enums\ProductStatus;
use App\Enums\UserPermission;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(UserPermission::ViewCatalogue);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Product $product): bool
    {
        return $user->hasPermission(UserPermission::ViewCatalogue);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Product $product): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue)
            && $product->status !== ProductStatus::PendingReview;
    }

    /**
     * Determine whether the user can update product status in bulk.
     */
    public function updateAny(User $user): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Product $product): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue)
            && $product->status === ProductStatus::PendingReview
            && $product->product_import_batch_id !== null;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Product $product): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Product $product): bool
    {
        return false;
    }
}
