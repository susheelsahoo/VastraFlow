<?php

namespace Tests\Unit\Policies;

use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Models\Store;
use App\Models\User;
use App\Policies\UserPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UserPolicyTest extends TestCase
{
    public function test_administrator_can_manage_staff_users(): void
    {
        $administrator = $this->userWithRole(UserRole::Admin);
        $target = $this->userWithRole(UserRole::InventoryManager);
        $policy = new UserPolicy;

        $this->assertTrue($policy->viewAny($administrator));
        $this->assertTrue($policy->view($administrator, $target));
        $this->assertTrue($policy->create($administrator));
        $this->assertTrue($policy->update($administrator, $target));
    }

    #[DataProvider('rolesWithoutUserManagementPermission')]
    public function test_non_administrator_roles_cannot_manage_staff_users(UserRole $role): void
    {
        $staffUser = $this->userWithRole($role);
        $target = $this->userWithRole(UserRole::Admin);
        $policy = new UserPolicy;

        $this->assertFalse($policy->viewAny($staffUser));
        $this->assertFalse($policy->view($staffUser, $target));
        $this->assertFalse($policy->create($staffUser));
        $this->assertFalse($policy->update($staffUser, $target));
    }

    public function test_sensitive_cashier_permissions_are_not_granted_by_default(): void
    {
        $cashier = $this->userWithRole(UserRole::CashierStoreOne);

        $this->assertTrue($cashier->hasPermission(UserPermission::UsePointOfSale));
        $this->assertFalse($cashier->hasPermission(UserPermission::ApplyDiscounts));
        $this->assertFalse($cashier->hasPermission(UserPermission::CancelSales));
        $this->assertFalse($cashier->hasPermission(UserPermission::ProcessReturns));
        $this->assertFalse($cashier->hasPermission(UserPermission::ProcessRefunds));
    }

    public function test_cashier_can_access_only_the_assigned_active_store(): void
    {
        $assignedStore = new Store(['code' => Store::STORE_ONE_CODE, 'is_active' => true]);
        $assignedStore->id = 1;
        $otherStore = new Store(['code' => Store::STORE_TWO_CODE, 'is_active' => true]);
        $otherStore->id = 2;
        $cashier = $this->userWithRole(UserRole::CashierStoreOne);
        $cashier->store_id = 1;

        $this->assertTrue($cashier->canAccessStore($assignedStore));
        $this->assertFalse($cashier->canAccessStore($otherStore));
    }

    public function test_administrator_and_inventory_manager_can_access_both_active_stores(): void
    {
        $store = new Store(['code' => Store::STORE_TWO_CODE, 'is_active' => true]);
        $store->id = 2;

        $this->assertTrue($this->userWithRole(UserRole::Admin)->canAccessStore($store));
        $this->assertTrue($this->userWithRole(UserRole::InventoryManager)->canAccessStore($store));
    }

    /** @return array<string, array{UserRole}> */
    public static function rolesWithoutUserManagementPermission(): array
    {
        return [
            'inventory manager' => [UserRole::InventoryManager],
            'store one cashier' => [UserRole::CashierStoreOne],
            'store two cashier' => [UserRole::CashierStoreTwo],
        ];
    }

    private function userWithRole(UserRole $role): User
    {
        return new User(['role' => $role, 'is_active' => true]);
    }
}
