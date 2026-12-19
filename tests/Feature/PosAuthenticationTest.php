<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PosAuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_pos_login_page_renders_for_guests(): void
    {
        $response = $this->get(route('pos.login'));

        $response->assertOk();
        $response->assertViewIs('pos.auth.login');
        $response->assertSee('Open your store counter');
        $response->assertSee('Sign in with an active administrator or assigned cashier account.');
    }

    public function test_assigned_cashier_logs_in_and_is_redirected_to_pos_register(): void
    {
        $store = Store::factory()->create(['code' => Store::STORE_ONE_CODE]);
        $cashier = User::factory()->cashierAt($store)->create();

        $response = $this->post(route('pos.login.store'), [
            'email' => $cashier->email,
            'password' => 'password',
        ]);

        $response->assertRedirectToRoute('pos.register');
        $this->assertAuthenticatedAs($cashier);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $cashier->id,
            'event' => 'staff_authentication.succeeded',
        ]);
    }

    public function test_inventory_manager_cannot_log_in_to_pos(): void
    {
        $inventoryManager = User::factory()->inventoryManager()->create();

        $response = $this->from(route('pos.login'))->post(route('pos.login.store'), [
            'email' => $inventoryManager->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('pos.login'));
        $response->assertSessionHasErrors([
            'email' => 'The provided credentials do not match an active POS account.',
        ]);
        $this->assertGuest();
    }

    public function test_cashier_without_store_assignment_cannot_log_in_to_pos(): void
    {
        $cashier = User::factory()->create([
            'role' => UserRole::CashierStoreOne,
            'store_id' => null,
        ]);

        $response = $this->post(route('pos.login.store'), [
            'email' => $cashier->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'The provided credentials do not match an active POS account.',
        ]);
        $this->assertGuest();
    }

    public function test_disabled_cashier_cannot_log_in_to_pos(): void
    {
        $store = Store::factory()->create(['code' => Store::STORE_ONE_CODE]);
        $cashier = User::factory()->cashierAt($store)->inactive()->create();

        $response = $this->post(route('pos.login.store'), [
            'email' => $cashier->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'The provided credentials do not match an active POS account.',
        ]);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'staff_authentication.failed',
        ]);
    }

    public function test_cashier_with_mismatched_store_assignment_cannot_log_in_to_pos(): void
    {
        $storeTwo = Store::factory()->create(['code' => Store::STORE_TWO_CODE]);
        $cashierOne = User::factory()->cashierAt($storeTwo, UserRole::CashierStoreOne)->create();

        $response = $this->post(route('pos.login.store'), [
            'email' => $cashierOne->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'The provided credentials do not match an active POS account.',
        ]);
        $this->assertGuest();
    }

    public function test_authenticated_inventory_manager_cannot_access_pos_register(): void
    {
        $inventoryManager = User::factory()->inventoryManager()->create();

        $this->actingAs($inventoryManager)
            ->get(route('pos.register'))
            ->assertForbidden();
    }

    public function test_disabled_authenticated_cashier_is_logged_out_to_pos_login(): void
    {
        $store = Store::factory()->create(['code' => Store::STORE_ONE_CODE]);
        $cashier = User::factory()->cashierAt($store)->inactive()->create();

        $response = $this->actingAs($cashier)->get(route('pos.register'));

        $response->assertRedirectToRoute('pos.login');
        $response->assertSessionHas('error', 'This staff account is disabled.');
        $this->assertGuest();
    }

    public function test_pos_user_can_log_out(): void
    {
        $administrator = User::factory()->admin()->create();

        $response = $this->actingAs($administrator)->post(route('pos.logout'));

        $response->assertRedirectToRoute('pos.login');
        $this->assertGuest();
    }
}
