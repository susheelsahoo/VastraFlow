<?php

namespace Tests\Feature\Storefront;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_is_logged_into_customer_guard(): void
    {
        $response = $this->post(route('customer.register.store'), [
            'first_name' => 'Simran',
            'last_name' => 'Gill',
            'email' => 'Simran.Gill@Example.com',
            'phone' => '+91 98150 11223',
            'password' => 'VelvetCouture#2026',
            'password_confirmation' => 'VelvetCouture#2026',
        ]);

        $response->assertRedirect(route('customer.account'));
        $this->assertAuthenticated('customer');

        $customer = Customer::query()->where('email', 'simran.gill@example.com')->firstOrFail();
        $this->assertFalse($customer->is_guest);
        $this->assertTrue($customer->is_active);
        $this->assertNull($customer->anonymized_at);
        $this->assertTrue(Hash::check('VelvetCouture#2026', (string) $customer->password));

        $audit = AuditLog::query()->where('event', 'customer_account.registered')->latest('id')->firstOrFail();
        $this->assertNull($audit->actor_id);
        $this->assertSame($customer->getKey(), $audit->auditable_id);
        $this->assertArrayNotHasKey('email', $audit->new_values ?? []);
        $this->assertArrayNotHasKey('phone', $audit->new_values ?? []);
    }

    public function test_registering_with_existing_guest_email_upgrades_guest_and_preserves_orders(): void
    {
        $guest = Customer::factory()->guest()->create([
            'first_name' => 'Guest',
            'last_name' => 'Buyer',
            'email' => 'buyer@example.com',
        ]);

        $order = Order::query()->create([
            'order_number' => 'GNW-GUEST123456',
            'customer_id' => $guest->getKey(),
            'customer_email' => 'buyer@example.com',
            'first_name' => 'Guest',
            'last_name' => 'Buyer',
            'address' => 'House 10',
            'city' => 'Chandigarh',
            'postal_code' => '160009',
            'delivery_method' => 'prepaid',
            'status' => 'pending',
            'subtotal' => 4500.00,
            'total' => 4500.00,
        ]);

        $response = $this->post(route('customer.register.store'), [
            'first_name' => 'Harpreet',
            'last_name' => 'Kaur',
            'email' => 'buyer@example.com',
            'phone' => '+91 98150 99887',
            'password' => 'SilkPhiran#2026',
            'password_confirmation' => 'SilkPhiran#2026',
        ]);

        $response->assertRedirect(route('customer.account'));
        $this->assertDatabaseCount('customers', 1);

        $guest->refresh();
        $this->assertFalse($guest->is_guest);
        $this->assertSame('Harpreet', $guest->first_name);
        $this->assertSame($guest->getKey(), $order->fresh()->customer_id);
    }

    public function test_active_registered_customer_can_log_in_and_out(): void
    {
        $customer = Customer::factory()->registered()->create([
            'email' => 'meera@example.com',
            'password' => 'Anarkali#2026Strong',
        ]);

        $this->post(route('customer.login.store'), [
            'email' => 'MEERA@EXAMPLE.COM',
            'password' => 'Anarkali#2026Strong',
        ])->assertRedirect(route('customer.account'));

        $this->assertAuthenticatedAs($customer, 'customer');

        $this->post(route('customer.logout'))
            ->assertRedirect(route('customer.login'));

        $this->assertGuest('customer');
    }

    public function test_guest_disabled_and_anonymized_customers_cannot_log_in(): void
    {
        Customer::factory()->guest()->create([
            'email' => 'guest@example.com',
            'password' => 'GuestSecret#2026',
        ]);
        Customer::factory()->registered()->inactive()->create([
            'email' => 'disabled@example.com',
            'password' => 'DisabledSecret#2026',
        ]);
        Customer::factory()->anonymized()->create();

        foreach ([
            ['email' => 'guest@example.com', 'password' => 'GuestSecret#2026'],
            ['email' => 'disabled@example.com', 'password' => 'DisabledSecret#2026'],
            ['email' => 'missing@example.com', 'password' => 'MissingSecret#2026'],
        ] as $attempt) {
            $this->post(route('customer.login.store'), $attempt)
                ->assertSessionHasErrors('email');
            $this->assertGuest('customer');
        }
    }

    public function test_customer_login_is_rate_limited_after_five_failed_attempts(): void
    {
        Customer::factory()->registered()->create([
            'email' => 'throttle@example.com',
            'password' => 'CorrectHorseBattery123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('customer.login.store'), [
                'email' => 'throttle@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('customer.login.store'), [
            'email' => 'throttle@example.com',
            'password' => 'CorrectHorseBattery123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('customer');
        $this->assertDatabaseHas('audit_logs', ['event' => 'customer_authentication.failed']);
    }

    public function test_signed_in_customer_session_is_revoked_when_account_is_disabled(): void
    {
        $customer = Customer::factory()->registered()->create();

        $this->actingAs($customer, 'customer');
        $customer->update(['is_active' => false]);

        $this->get(route('customer.account'))
            ->assertRedirect(route('customer.login'));

        $this->assertGuest('customer');
    }

    public function test_customer_can_request_and_complete_password_reset(): void
    {
        Notification::fake();

        $customer = Customer::factory()->registered()->create([
            'email' => 'reset@example.com',
            'password' => 'OldPassword#2026',
        ]);

        $this->post(route('customer.password.email'), [
            'email' => 'reset@example.com',
        ])->assertSessionHas('status');

        Notification::assertSentTo($customer, ResetPassword::class, function (ResetPassword $notification) use ($customer): bool {
            $url = $notification->toMail($customer)->actionUrl;

            return str_contains($url, '/reset-password/') && str_contains($url, 'reset%40example.com');
        });

        $token = Password::broker('customers')->createToken($customer);
        $this->assertSame(1, DB::table('customer_password_reset_tokens')->where('email', 'reset@example.com')->count());

        $this->post(route('customer.password.update'), [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'NewCouturePass#2026',
            'password_confirmation' => 'NewCouturePass#2026',
        ])->assertRedirect(route('customer.login'));

        $this->assertTrue(Hash::check('NewCouturePass#2026', (string) $customer->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'customer_password_reset.completed']);
    }
}
