<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_administrator_login(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirectToRoute('admin.login');
    }

    public function test_inventory_manager_can_view_dashboard_without_user_management_navigation(): void
    {
        $inventoryManager = User::factory()->inventoryManager()->create();

        $response = $this->actingAs($inventoryManager)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Staff Users');
    }

    public function test_administrator_can_view_dashboard(): void
    {
        $administrator = User::factory()->admin()->create();

        $response = $this->actingAs($administrator)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewIs('admin.dashboard');
        $response->assertSee('aria-label="Primary header"', false);
        $response->assertSee('aria-label="Admin navigation"', false);
        $response->assertSee('aria-label="Main content"', false);
        $response->assertSee('Staff Access');
        $response->assertSee($administrator->name);
    }

    public function test_dashboard_escapes_administrator_name(): void
    {
        $administrator = User::factory()->admin()->create([
            'name' => "Administrator <script>alert('xss')</script>",
        ]);

        $response = $this->actingAs($administrator)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
    }
}
