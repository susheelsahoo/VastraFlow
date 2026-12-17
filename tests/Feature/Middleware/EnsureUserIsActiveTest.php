<?php

namespace Tests\Feature\Middleware;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class EnsureUserIsActiveTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_disabled_authenticated_staff_is_logged_out_and_redirected(): void
    {
        $staffUser = User::factory()->admin()->inactive()->create();

        $response = $this->actingAs($staffUser)->get(route('admin.dashboard'));

        $response->assertRedirectToRoute('admin.login');
        $response->assertSessionHas('error', 'This staff account is disabled.');
        $this->assertGuest();
    }

    public function test_active_authenticated_staff_can_continue(): void
    {
        $staffUser = User::factory()->inventoryManager()->create();

        $response = $this->actingAs($staffUser)->get(route('admin.dashboard'));

        $response->assertOk();
    }
}
