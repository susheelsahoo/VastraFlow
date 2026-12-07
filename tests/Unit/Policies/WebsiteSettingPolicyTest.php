<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Policies\WebsiteSettingPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WebsiteSettingPolicyTest extends TestCase
{
    public function test_administrator_can_view_and_update_website_settings(): void
    {
        $administrator = $this->userWithRole(UserRole::Admin);
        $websiteSetting = new WebsiteSetting;
        $policy = new WebsiteSettingPolicy;

        $this->assertTrue($policy->viewAny($administrator));
        $this->assertTrue($policy->view($administrator, $websiteSetting));
        $this->assertTrue($policy->update($administrator, $websiteSetting));
        $this->assertFalse($policy->create($administrator));
        $this->assertFalse($policy->delete($administrator, $websiteSetting));
    }

    #[DataProvider('rolesWithoutSettingsPermission')]
    public function test_non_administrator_roles_cannot_manage_website_settings(UserRole $role): void
    {
        $staffUser = $this->userWithRole($role);
        $websiteSetting = new WebsiteSetting;
        $policy = new WebsiteSettingPolicy;

        $this->assertFalse($policy->viewAny($staffUser));
        $this->assertFalse($policy->view($staffUser, $websiteSetting));
        $this->assertFalse($policy->update($staffUser, $websiteSetting));
    }

    /** @return array<string, array{UserRole}> */
    public static function rolesWithoutSettingsPermission(): array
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
