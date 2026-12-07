<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Inventory;
use App\Models\StockMovement;
use App\Models\User;
use App\Policies\InventoryPolicy;
use App\Policies\StockMovementPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InventoryPolicyTest extends TestCase
{
    #[DataProvider('inventoryManagementRoles')]
    public function test_authorized_roles_can_view_and_manage_inventory(UserRole $role): void
    {
        $user = $this->userWithRole($role);
        $inventory = new Inventory;
        $inventoryPolicy = new InventoryPolicy;
        $movementPolicy = new StockMovementPolicy;

        $this->assertTrue($inventoryPolicy->viewAny($user));
        $this->assertTrue($inventoryPolicy->view($user, $inventory));
        $this->assertTrue($inventoryPolicy->update($user, $inventory));
        $this->assertTrue($inventoryPolicy->adjust($user, $inventory));
        $this->assertTrue($movementPolicy->viewAny($user));
        $this->assertFalse($movementPolicy->update($user, new StockMovement));
        $this->assertFalse($movementPolicy->delete($user, new StockMovement));
    }

    #[DataProvider('cashierRoles')]
    public function test_cashiers_cannot_view_or_manage_inventory(UserRole $role): void
    {
        $user = $this->userWithRole($role);
        $inventory = new Inventory;
        $inventoryPolicy = new InventoryPolicy;
        $movementPolicy = new StockMovementPolicy;

        $this->assertFalse($inventoryPolicy->viewAny($user));
        $this->assertFalse($inventoryPolicy->view($user, $inventory));
        $this->assertFalse($inventoryPolicy->update($user, $inventory));
        $this->assertFalse($inventoryPolicy->adjust($user, $inventory));
        $this->assertFalse($movementPolicy->viewAny($user));
    }

    /** @return array<string, array{UserRole}> */
    public static function inventoryManagementRoles(): array
    {
        return [
            'administrator' => [UserRole::Admin],
            'inventory manager' => [UserRole::InventoryManager],
        ];
    }

    /** @return array<string, array{UserRole}> */
    public static function cashierRoles(): array
    {
        return [
            'store one cashier' => [UserRole::CashierStoreOne],
            'store two cashier' => [UserRole::CashierStoreTwo],
        ];
    }

    private function userWithRole(UserRole $role): User
    {
        return new User(['role' => $role, 'is_active' => true]);
    }
}
