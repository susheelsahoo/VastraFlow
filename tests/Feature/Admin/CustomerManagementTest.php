<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_staff_login(): void
    {
        $this->get(route('admin.customers.index'))->assertRedirectToRoute('admin.login');
    }

    public function test_inventory_manager_cannot_access_customer_records(): void
    {
        $inventoryManager = User::factory()->inventoryManager()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($inventoryManager)->get(route('admin.customers.index'))->assertForbidden();
        $this->actingAs($inventoryManager)->get(route('admin.customers.show', $customer))->assertForbidden();
    }

    public function test_administrator_can_search_customers_and_names_are_escaped(): void
    {
        $administrator = User::factory()->admin()->create();
        Customer::factory()->create([
            'first_name' => "Asha <script>alert('xss')</script>",
            'last_name' => 'Shah',
            'email' => 'asha@example.com',
        ]);
        Customer::factory()->create(['first_name' => 'Different', 'last_name' => 'Customer']);

        $response = $this->actingAs($administrator)->get(route('admin.customers.index', ['search' => 'Asha Shah']));

        $response->assertOk();
        $response->assertViewIs('admin.customers.index');
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
        $response->assertDontSee('Different Customer');
    }

    public function test_administrator_can_open_customer_create_detail_and_edit_screens(): void
    {
        $administrator = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $address = CustomerAddress::factory()->for($customer)->create(['label' => 'Main Home']);

        $this->actingAs($administrator)->get(route('admin.customers.create'))
            ->assertOk()
            ->assertSee('Add Customer');

        $this->actingAs($administrator)->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee($customer->public_id)
            ->assertSee($address->label);

        $this->actingAs($administrator)->get(route('admin.customers.edit', $customer))
            ->assertOk()
            ->assertSee('Edit Customer')
            ->assertSee($address->address_line_1);
    }

    public function test_administrator_creates_customer_with_address_and_privacy_safe_audit_record(): void
    {
        $administrator = User::factory()->admin()->create();

        $response = $this->actingAs($administrator)->post(route('admin.customers.store'), [
            'first_name' => '  Priya ',
            'last_name' => ' Sharma  ',
            'email' => ' PRIYA@EXAMPLE.COM ',
            'phone' => '+91 98765 43210',
            'is_active' => '1',
            'addresses' => [$this->addressPayload()],
        ]);

        $customer = Customer::query()->where('email', 'priya@example.com')->firstOrFail();

        $response->assertRedirectToRoute('admin.customers.show', $customer);
        $this->assertSame('Priya', $customer->first_name);
        $this->assertSame('Sharma', $customer->last_name);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $customer->public_id);
        $this->assertDatabaseHas('customer_addresses', [
            'customer_id' => $customer->id,
            'label' => 'Home',
            'is_default_billing' => true,
            'is_default_shipping' => true,
        ]);

        $audit = AuditLog::query()->where('event', 'customer.created')->firstOrFail();
        $encodedAudit = json_encode([$audit->old_values, $audit->new_values], JSON_THROW_ON_ERROR);
        $this->assertSame($administrator->id, $audit->actor_id);
        $this->assertStringNotContainsString('priya@example.com', $encodedAudit);
        $this->assertStringNotContainsString('+91 98765 43210', $encodedAudit);
        $this->assertStringNotContainsString('MG Road', $encodedAudit);
    }

    public function test_customer_requires_a_contact_method_and_only_one_default_address(): void
    {
        $administrator = User::factory()->admin()->create();
        $secondAddress = $this->addressPayload(['label' => 'Office']);

        $response = $this->actingAs($administrator)->post(route('admin.customers.store'), [
            'first_name' => 'Priya',
            'last_name' => 'Sharma',
            'email' => '',
            'phone' => '',
            'is_active' => '1',
            'addresses' => [$this->addressPayload(), $secondAddress],
        ]);

        $response->assertSessionHasErrors(['email', 'phone', 'addresses']);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_administrator_updates_customer_and_retains_existing_addresses(): void
    {
        $administrator = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['email' => 'old@example.com']);
        $address = CustomerAddress::factory()->for($customer)->defaultBilling()->create();

        $response = $this->actingAs($administrator)->put(route('admin.customers.update', $customer), [
            'first_name' => 'Updated',
            'last_name' => 'Customer',
            'email' => 'updated@example.com',
            'phone' => '',
            'is_active' => '0',
            'addresses' => [
                $this->addressPayload([
                    'id' => $address->id,
                    'label' => 'Primary Home',
                    'is_default_billing' => '0',
                    'is_default_shipping' => '1',
                ]),
                $this->addressPayload([
                    'label' => 'Office',
                    'address_line_1' => '42 Business Park',
                    'is_default_billing' => '1',
                    'is_default_shipping' => '0',
                ]),
            ],
        ]);

        $response->assertRedirectToRoute('admin.customers.show', $customer);
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'email' => 'updated@example.com',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('customer_addresses', [
            'id' => $address->id,
            'label' => 'Primary Home',
            'is_default_shipping' => true,
        ]);
        $this->assertSame(2, $customer->addresses()->count());
        $this->assertSame(1, $customer->addresses()->where('is_default_billing', true)->count());
        $this->assertSame(1, $customer->addresses()->where('is_default_shipping', true)->count());

        $audit = AuditLog::query()->where('event', 'customer.updated')->firstOrFail();
        $encodedAudit = json_encode([$audit->old_values, $audit->new_values], JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('email', $encodedAudit);
        $this->assertStringNotContainsString('updated@example.com', $encodedAudit);
        $this->assertStringNotContainsString('42 Business Park', $encodedAudit);
    }

    public function test_customer_cannot_update_an_address_owned_by_another_customer(): void
    {
        $administrator = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $otherAddress = CustomerAddress::factory()->create();

        $response = $this->actingAs($administrator)->put(route('admin.customers.update', $customer), [
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'is_active' => '1',
            'addresses' => [$this->addressPayload(['id' => $otherAddress->id])],
        ]);

        $response->assertSessionHasErrors(['addresses.0.id']);
        $this->assertNotSame($customer->id, $otherAddress->customer_id);
    }

    public function test_customer_deletion_route_is_not_registered(): void
    {
        $this->assertFalse(Route::has('admin.customers.destroy'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function addressPayload(array $overrides = []): array
    {
        return array_replace([
            'label' => 'Home',
            'recipient_name' => 'Priya Sharma',
            'phone' => '+91 98765 43210',
            'address_line_1' => '12 MG Road',
            'address_line_2' => 'Near City Centre',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'postal_code' => '560001',
            'country' => 'India',
            'is_default_billing' => '1',
            'is_default_shipping' => '1',
        ], $overrides);
    }
}
