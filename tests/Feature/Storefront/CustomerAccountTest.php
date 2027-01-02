<?php

namespace Tests\Feature\Storefront;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_customer_login_for_account_routes(): void
    {
        $this->get(route('customer.account'))->assertRedirect(route('customer.login'));
        $this->put(route('customer.profile.update'))->assertRedirect(route('customer.login'));
    }

    public function test_customer_can_manage_own_profile_and_addresses_with_ten_address_cap(): void
    {
        $customer = Customer::factory()->registered()->create([
            'first_name' => 'Aarti',
            'last_name' => 'Verma',
            'email' => 'aarti@example.com',
        ]);

        $this->actingAs($customer, 'customer')
            ->put(route('customer.profile.update'), [
                'first_name' => 'Aarti',
                'last_name' => 'Kapoor',
                'email' => 'aarti.kapoor@example.com',
                'phone' => '+91 98111 22334',
            ])
            ->assertRedirect(route('customer.account'));

        $this->assertSame('Kapoor', $customer->fresh()->last_name);
        $this->assertSame('aarti.kapoor@example.com', $customer->fresh()->email);

        $this->actingAs($customer, 'customer')
            ->post(route('customer.addresses.store'), [
                'label' => 'Home',
                'recipient_name' => 'Aarti Kapoor',
                'phone' => '+91 98111 22334',
                'address_line_1' => 'House 142, Sector 9-B',
                'address_line_2' => '',
                'city' => 'Chandigarh',
                'state' => 'Punjab',
                'postal_code' => '160009',
                'country' => 'India',
                'is_default_shipping' => '1',
                'is_default_billing' => '1',
            ])
            ->assertRedirect(route('customer.account'));

        $address = $customer->addresses()->firstOrFail();
        $this->assertTrue($address->is_default_shipping);
        $this->assertTrue($address->is_default_billing);

        CustomerAddress::factory()->count(9)->create(['customer_id' => $customer->getKey()]);

        $this->actingAs($customer, 'customer')
            ->post(route('customer.addresses.store'), [
                'label' => 'Overflow',
                'recipient_name' => 'Aarti Kapoor',
                'address_line_1' => 'Line 11',
                'city' => 'Chandigarh',
                'state' => 'Punjab',
                'postal_code' => '160009',
                'country' => 'India',
            ])
            ->assertSessionHasErrors('label');

        $this->assertCount(10, $customer->addresses()->get());

        $this->actingAs($customer, 'customer')
            ->delete(route('customer.addresses.destroy', $address))
            ->assertRedirect(route('customer.account'));

        $this->assertDatabaseMissing('customer_addresses', ['id' => $address->getKey()]);
    }

    public function test_customer_cannot_access_another_customers_address_or_order(): void
    {
        $customerA = Customer::factory()->registered()->create();
        $customerB = Customer::factory()->registered()->create();
        $addressB = CustomerAddress::factory()->create(['customer_id' => $customerB->getKey()]);

        $orderB = Order::query()->create([
            'order_number' => 'GNW-OTHERORDER1',
            'customer_id' => $customerB->getKey(),
            'customer_email' => $customerB->email,
            'first_name' => $customerB->first_name,
            'last_name' => $customerB->last_name,
            'address' => '22 Mall Road',
            'city' => 'Ludhiana',
            'postal_code' => '141001',
            'delivery_method' => 'prepaid',
            'status' => 'pending',
            'subtotal' => 7500.00,
            'total' => 7500.00,
        ]);

        $this->actingAs($customerA, 'customer')
            ->put(route('customer.addresses.update', $addressB), [
                'label' => 'Hijack',
                'recipient_name' => 'Customer A',
                'address_line_1' => '123 Fake St',
                'city' => 'Delhi',
                'state' => 'Delhi',
                'postal_code' => '110001',
                'country' => 'India',
            ])
            ->assertNotFound();

        $this->actingAs($customerA, 'customer')
            ->delete(route('customer.addresses.destroy', $addressB))
            ->assertNotFound();

        $this->actingAs($customerA, 'customer')
            ->get(route('customer.orders.show', $orderB))
            ->assertNotFound();

        $this->actingAs($customerB, 'customer')
            ->get(route('customer.orders.show', $orderB))
            ->assertOk()
            ->assertSee('GNW-OTHERORDER1');
    }

    public function test_guest_and_authenticated_checkout_link_customer_identity(): void
    {
        config([
            'services.razorpay.key_id' => 'rzp_test_store',
            'services.razorpay.key_secret' => 'test_secret',
        ]);
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_test_checkout',
                'amount' => 320000,
                'currency' => 'INR',
            ]),
        ]);

        $product = Product::factory()->published()->create(['price' => 3200.00]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->getKey(),
            'is_active' => true,
        ]);
        Inventory::factory()->for($variant, 'variant')->for(Store::factory())->create([
            'quantity_on_hand' => 5,
            'quantity_reserved' => 0,
        ]);

        $this->withHeader('Accept', 'application/json')->post(route('storefront.checkout.store'), [
            'email' => 'guest.shopper@example.com',
            'phone' => '+91 98765 43210',
            'first_name' => 'Neha',
            'last_name' => 'Sharma',
            'address' => '15 Model Town',
            'city' => 'Jalandhar, PB',
            'postal_code' => '144003',
            'delivery_method' => 'prepaid',
            'cart' => json_encode([['id' => $product->getKey(), 'variant_id' => $variant->getKey(), 'qty' => 1]]),
        ])->assertOk()
            ->assertJsonPath('razorpay_checkout.order_id', 'order_test_checkout');

        $guest = Customer::query()->where('email', 'guest.shopper@example.com')->firstOrFail();
        $this->assertTrue($guest->is_guest);
        $this->assertDatabaseHas('orders', [
            'customer_id' => $guest->getKey(),
            'customer_email' => 'guest.shopper@example.com',
        ]);
        $this->assertDatabaseHas('payments', [
            'payment_method' => 'razorpay',
            'provider' => 'razorpay',
            'provider_reference' => 'order_test_checkout',
            'status' => 'pending',
            'amount' => 3200.00,
        ]);

        $registered = Customer::factory()->registered()->create(['email' => 'member@example.com']);

        $this->actingAs($registered, 'customer')
            ->get(route('storefront.checkout'))
            ->assertOk()
            ->assertSee($registered->email);

        $this->actingAs($registered, 'customer')
            ->post(route('storefront.checkout.store'), [
                'email' => 'member@example.com',
                'phone' => '+91 98765 43211',
                'first_name' => $registered->first_name,
                'last_name' => $registered->last_name,
                'address' => '99 Sarabha Nagar',
                'city' => 'Ludhiana',
                'postal_code' => '141001',
                'delivery_method' => 'cod',
                'save_address' => '1',
                'cart' => json_encode([['id' => $product->getKey(), 'variant_id' => $variant->getKey(), 'qty' => 2]]),
            ])->assertRedirect(route('storefront.checkout'));

        $this->assertDatabaseHas('orders', [
            'customer_id' => $registered->getKey(),
            'customer_email' => 'member@example.com',
        ]);
        $this->assertDatabaseHas('customer_addresses', [
            'customer_id' => $registered->getKey(),
            'address_line_1' => '99 Sarabha Nagar',
            'postal_code' => '141001',
        ]);
    }

    public function test_self_service_anonymization_scrubs_pii_preserves_orders_and_omits_pii_from_audits(): void
    {
        $customer = Customer::factory()->registered()->create([
            'first_name' => 'Ritu',
            'last_name' => 'Bedi',
            'email' => 'ritu.bedi@example.com',
            'phone' => '+91 98765 00000',
            'password' => 'KeepMeSafe#2026',
        ]);
        CustomerAddress::factory()->create(['customer_id' => $customer->getKey()]);
        DB::table('customer_password_reset_tokens')->insert([
            'email' => 'ritu.bedi@example.com',
            'token' => 'token-hash',
            'created_at' => now(),
        ]);
        $order = Order::query()->create([
            'order_number' => 'GNW-RETAIN1234',
            'customer_id' => $customer->getKey(),
            'customer_email' => 'ritu.bedi@example.com',
            'customer_phone' => '+91 98765 00000',
            'first_name' => 'Ritu',
            'last_name' => 'Bedi',
            'address' => 'House 7',
            'city' => 'Amritsar',
            'postal_code' => '143001',
            'delivery_method' => 'prepaid',
            'status' => 'completed',
            'subtotal' => 5400.00,
            'total' => 5400.00,
        ]);

        $this->actingAs($customer, 'customer')
            ->post(route('customer.anonymize'), ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($customer, 'customer')
            ->post(route('customer.anonymize'), ['current_password' => 'KeepMeSafe#2026'])
            ->assertRedirect(route('storefront.home'));

        $this->assertGuest('customer');
        $customer->refresh();

        $this->assertSame('Anonymized', $customer->first_name);
        $this->assertSame('Customer', $customer->last_name);
        $this->assertNull($customer->email);
        $this->assertNull($customer->phone);
        $this->assertNull($customer->password);
        $this->assertFalse($customer->is_active);
        $this->assertNotNull($customer->anonymized_at);
        $this->assertDatabaseCount('customer_addresses', 0);
        $this->assertSame(0, DB::table('customer_password_reset_tokens')->count());

        $this->assertSame($customer->getKey(), $order->fresh()->customer_id);
        $this->assertNull($order->fresh()->customer_phone);

        $audit = AuditLog::query()->where('event', 'customer.anonymized')->latest('id')->firstOrFail();
        $this->assertNull($audit->actor_id);
        $this->assertArrayNotHasKey('email', $audit->new_values ?? []);
        $this->assertArrayNotHasKey('phone', $audit->new_values ?? []);
    }

    public function test_admin_can_anonymize_customer_and_non_admin_and_guards_are_isolated(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $cashier = User::factory()->create(['role' => UserRole::CashierStoreOne, 'is_active' => true]);
        $customer = Customer::factory()->registered()->create(['email' => 'target@example.com']);

        Order::query()->create([
            'order_number' => 'GNW-ADMINVIEW99',
            'customer_id' => $customer->getKey(),
            'customer_email' => 'target@example.com',
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'address' => 'Sector 17',
            'city' => 'Chandigarh',
            'postal_code' => '160017',
            'delivery_method' => 'prepaid',
            'status' => 'pending',
            'subtotal' => 2900.00,
            'total' => 2900.00,
        ]);

        // Guard isolation
        $this->actingAs($customer, 'customer')
            ->get(route('admin.customers.index'))
            ->assertRedirect(route('admin.login'));

        $this->assertAuthenticated('customer');
        Auth::guard('customer')->logout();

        $this->actingAs($admin, 'web')
            ->get(route('customer.account'))
            ->assertRedirect(route('customer.login'));

        // Non-admin staff cannot anonymize
        $this->actingAs($cashier, 'web')
            ->post(route('admin.customers.anonymize', $customer))
            ->assertForbidden();

        // Admin sees order history and can anonymize
        $this->actingAs($admin, 'web')
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('GNW-ADMINVIEW99');

        $this->actingAs($admin, 'web')
            ->post(route('admin.customers.anonymize', $customer))
            ->assertRedirect(route('admin.customers.show', $customer));

        $customer->refresh();
        $this->assertNotNull($customer->anonymized_at);
        $this->assertFalse($customer->is_active);
    }
}
