<?php

namespace App\Policies;

use App\Enums\UserPermission;
use App\Models\ProductCollection;
use App\Models\User;

class ProductCollectionPolicy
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
    public function view(User $user, ProductCollection $productCollection): bool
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
    public function update(User $user, ProductCollection $productCollection): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ProductCollection $productCollection): bool
    {
        return $user->hasPermission(UserPermission::ManageCatalogue);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ProductCollection $productCollection): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ProductCollection $productCollection): bool
    {
        return false;
    }
}
