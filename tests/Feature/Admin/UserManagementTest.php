<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_staff_login(): void
    {
        $response = $this->get(route('admin.users.index'));

        $response->assertRedirectToRoute('admin.login');
    }

    public function test_inventory_manager_cannot_manage_staff_accounts(): void
    {
        $inventoryManager = User::factory()->inventoryManager()->create();

        $response = $this->actingAs($inventoryManager)->get(route('admin.users.index'));

        $response->assertForbidden();
    }

    public function test_administrator_can_view_staff_accounts_with_escaped_names(): void
    {
        $administrator = User::factory()->admin()->create();
        User::factory()->inventoryManager()->create(['name' => "Manager <script>alert('xss')</script>"]);

        $response = $this->actingAs($administrator)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertViewIs('admin.users.index');
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
    }

    public function test_administrator_creates_cashier_with_matching_store_and_audit_record(): void
    {
        $administrator = User::factory()->admin()->create();
        $store = Store::factory()->create(['code' => Store::STORE_ONE_CODE, 'name' => 'Store 1']);

        $response = $this->actingAs($administrator)->post(route('admin.users.store'), [
            'name' => 'Store One Cashier',
            'email' => 'cashier1@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => UserRole::CashierStoreOne->value,
            'store_id' => $store->id,
            'is_active' => '1',
        ]);

        $cashier = User::query()->where('email', 'cashier1@example.com')->firstOrFail();
        $response->assertRedirectToRoute('admin.users.edit', $cashier);
        $this->assertSame(UserRole::CashierStoreOne, $cashier->role);
        $this->assertSame($store->id, $cashier->store_id);
        $this->assertTrue(Hash::check('secure-password', $cashier->password));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $administrator->id,
            'event' => 'staff_user.created',
            'auditable_id' => $cashier->id,
        ]);
    }

    public function test_cashier_store_must_match_the_selected_role(): void
    {
        $administrator = User::factory()->admin()->create();
        $storeTwo = Store::factory()->create(['code' => Store::STORE_TWO_CODE]);

        $response = $this->actingAs($administrator)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => 'Wrong Store Cashier',
                'email' => 'cashier@example.com',
                'password' => 'secure-password',
                'password_confirmation' => 'secure-password',
                'role' => UserRole::CashierStoreOne->value,
                'store_id' => $storeTwo->id,
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('admin.users.create'));
        $response->assertSessionHasErrors(['store_id' => 'The selected store must match the cashier role.']);
        $this->assertDatabaseMissing('users', ['email' => 'cashier@example.com']);
    }

    public function test_non_cashier_cannot_be_assigned_to_a_store(): void
    {
        $administrator = User::factory()->admin()->create();
        $store = Store::factory()->create(['code' => Store::STORE_ONE_CODE]);

        $response = $this->actingAs($administrator)->post(route('admin.users.store'), [
            'name' => 'Inventory Manager',
            'email' => 'manager@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => UserRole::InventoryManager->value,
            'store_id' => $store->id,
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors(['store_id' => 'Only cashier accounts may be assigned to a store.']);
        $this->assertDatabaseMissing('users', ['email' => 'manager@example.com']);
    }

    public function test_administrator_updates_and_disables_another_staff_account(): void
    {
        $administrator = User::factory()->admin()->create();
        $staffUser = User::factory()->inventoryManager()->create();

        $response = $this->actingAs($administrator)->put(route('admin.users.update', $staffUser), [
            'name' => 'Updated Manager',
            'email' => 'updated.manager@example.com',
            'password' => '',
            'password_confirmation' => '',
            'role' => UserRole::InventoryManager->value,
            'store_id' => '',
            'is_active' => '0',
        ]);

        $response->assertRedirectToRoute('admin.users.edit', $staffUser);
        $this->assertDatabaseHas('users', [
            'id' => $staffUser->id,
            'name' => 'Updated Manager',
            'email' => 'updated.manager@example.com',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $administrator->id,
            'event' => 'staff_user.updated',
            'auditable_id' => $staffUser->id,
        ]);
    }

    public function test_administrator_cannot_change_own_role_or_disable_own_account(): void
    {
        $administrator = User::factory()->admin()->create();

        $response = $this->actingAs($administrator)->put(route('admin.users.update', $administrator), [
            'name' => $administrator->name,
            'email' => $administrator->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => UserRole::InventoryManager->value,
            'store_id' => '',
            'is_active' => '0',
        ]);

        $response->assertSessionHasErrors(['role', 'is_active']);
        $administrator->refresh();
        $this->assertSame(UserRole::Admin, $administrator->role);
        $this->assertTrue($administrator->is_active);
    }
}
