<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_active_staff_can_request_a_password_reset_link(): void
    {
        Notification::fake();
        $staffUser = User::factory()->inventoryManager()->create();

        $response = $this->post(route('admin.password.email'), ['email' => $staffUser->email]);

        $response->assertSessionHas(
            'status',
            'If an active staff account matches that email, a reset link has been sent.',
        );
        Notification::assertSentTo($staffUser, ResetPassword::class);
        $this->assertDatabaseHas('audit_logs', ['event' => 'staff_password_reset.requested']);
    }

    public function test_disabled_staff_does_not_receive_a_password_reset_link(): void
    {
        Notification::fake();
        $staffUser = User::factory()->admin()->inactive()->create();

        $response = $this->post(route('admin.password.email'), ['email' => $staffUser->email]);

        $response->assertSessionHas(
            'status',
            'If an active staff account matches that email, a reset link has been sent.',
        );
        Notification::assertNothingSent();
    }

    public function test_valid_token_resets_active_staff_password_and_records_audit(): void
    {
        $staffUser = User::factory()->admin()->create();
        $token = Password::broker()->createToken($staffUser);

        $response = $this->post(route('admin.password.update'), [
            'token' => $token,
            'email' => $staffUser->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

        $response->assertRedirectToRoute('admin.login');
        $this->assertTrue(Hash::check('new-secure-password', $staffUser->refresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $staffUser->id,
            'event' => 'staff_password_reset.completed',
            'auditable_id' => $staffUser->id,
        ]);
    }

    public function test_invalid_token_does_not_change_password(): void
    {
        $staffUser = User::factory()->admin()->create();

        $response = $this->post(route('admin.password.update'), [
            'token' => 'invalid-token',
            'email' => $staffUser->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $staffUser->refresh()->password));
        $this->assertDatabaseMissing('audit_logs', ['event' => 'staff_password_reset.completed']);
    }
}
