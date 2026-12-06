<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use App\Policies\CategoryPolicy;
use App\Policies\ProductCollectionPolicy;
use App\Policies\ProductPolicy;
use PHPUnit\Framework\TestCase;

class CataloguePolicyTest extends TestCase
{
    public function test_administrator_and_inventory_manager_can_manage_catalogue(): void
    {
        foreach ([UserRole::Admin, UserRole::InventoryManager] as $role) {
            $user = new User(['role' => $role, 'is_active' => true]);

            $this->assertTrue((new CategoryPolicy)->viewAny($user));
            $this->assertTrue((new CategoryPolicy)->create($user));
            $this->assertTrue((new ProductCollectionPolicy)->create($user));
            $this->assertTrue((new ProductPolicy)->create($user));
            $this->assertTrue((new ProductPolicy)->update($user, new Product));
        }
    }

    public function test_cashier_and_inactive_users_cannot_access_catalogue(): void
    {
        $cashier = new User(['role' => UserRole::CashierStoreOne, 'is_active' => true]);
        $inactiveManager = new User(['role' => UserRole::InventoryManager, 'is_active' => false]);

        foreach ([$cashier, $inactiveManager] as $user) {
            $this->assertFalse((new CategoryPolicy)->viewAny($user));
            $this->assertFalse((new ProductCollectionPolicy)->create($user));
            $this->assertFalse((new ProductPolicy)->create($user));
        }
    }

    public function test_products_cannot_be_deleted_through_catalogue_management(): void
    {
        $administrator = new User(['role' => UserRole::Admin, 'is_active' => true]);

        $this->assertFalse((new ProductPolicy)->delete($administrator, new Product));
    }
}
