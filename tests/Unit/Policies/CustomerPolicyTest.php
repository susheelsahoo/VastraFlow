<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;
use App\Policies\CustomerPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CustomerPolicyTest extends TestCase
{
    public function test_administrator_can_view_and_manage_customers(): void
    {
        $administrator = $this->userWithRole(UserRole::Admin);
        $customer = new Customer;
        $policy = new CustomerPolicy;

        $this->assertTrue($policy->viewAny($administrator));
        $this->assertTrue($policy->view($administrator, $customer));
        $this->assertTrue($policy->create($administrator));
        $this->assertTrue($policy->update($administrator, $customer));
        $this->assertTrue($policy->anonymize($administrator, $customer));
        $this->assertFalse($policy->delete($administrator, $customer));
        $this->assertFalse($policy->restore($administrator, $customer));
        $this->assertFalse($policy->forceDelete($administrator, $customer));
    }

    #[DataProvider('nonAdministratorRoles')]
    public function test_non_administrator_roles_cannot_access_customers(UserRole $role): void
    {
        $user = $this->userWithRole($role);
        $customer = new Customer;
        $policy = new CustomerPolicy;

        $this->assertFalse($policy->viewAny($user));
        $this->assertFalse($policy->view($user, $customer));
        $this->assertFalse($policy->create($user));
        $this->assertFalse($policy->update($user, $customer));
        $this->assertFalse($policy->anonymize($user, $customer));
    }

    /** @return array<string, array{UserRole}> */
    public static function nonAdministratorRoles(): array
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
