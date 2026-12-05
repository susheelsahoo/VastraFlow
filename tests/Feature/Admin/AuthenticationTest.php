<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_page_renders_for_guests(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertOk();
        $response->assertViewIs('admin.auth.login');
        $response->assertSee('Sign in with your active staff account.');
    }

    public function test_valid_administrator_credentials_authenticate_and_redirect_to_dashboard(): void
    {
        $administrator = User::factory()->admin()->create();

        $response = $this->post(route('admin.login.store'), [
            'email' => $administrator->email,
            'password' => 'password',
        ]);

        $response->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($administrator);
    }

    public function test_invalid_password_is_rejected_without_authenticating(): void
    {
        $administrator = User::factory()->admin()->create();

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => $administrator->email,
            'password' => 'incorrect-password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors([
            'email' => 'The provided credentials do not match an active staff account.',
        ]);
        $this->assertGuest();
    }

    public function test_inventory_manager_credentials_authenticate(): void
    {
        $inventoryManager = User::factory()->inventoryManager()->create();

        $response = $this->post(route('admin.login.store'), [
            'email' => $inventoryManager->email,
            'password' => 'password',
        ]);

        $response->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($inventoryManager);
    }

    public function test_disabled_staff_credentials_are_rejected_and_audited(): void
    {
        $administrator = User::factory()->admin()->inactive()->create();

        $response = $this->post(route('admin.login.store'), [
            'email' => $administrator->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'The provided credentials do not match an active staff account.',
        ]);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'staff_authentication.failed']);
    }

    public function test_email_and_password_are_required(): void
    {
        $response = $this->post(route('admin.login.store'));

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        $administrator = User::factory()->admin()->create();
        $throttleKey = Str::transliterate(Str::lower($administrator->email).'|127.0.0.1');

        foreach (range(1, 5) as $attempt) {
            $this->post(route('admin.login.store'), [
                'email' => $administrator->email,
                'password' => 'incorrect-password',
            ]);
        }

        $response = $this->post(route('admin.login.store'), [
            'email' => $administrator->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many login attempts.',
            session('errors')->first('email'),
        );
        $this->assertTrue(RateLimiter::tooManyAttempts($throttleKey, 5));
        $this->assertGuest();
    }

    public function test_authenticated_administrator_can_log_out(): void
    {
        $administrator = User::factory()->admin()->create();

        $response = $this->actingAs($administrator)->post(route('admin.logout'));

        $response->assertRedirectToRoute('admin.login');
        $this->assertGuest();
    }
}
