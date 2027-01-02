<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_validation_requires_valid_whatsapp_phone_shipping_and_cart(): void
    {
        $this->get(route('storefront.checkout'))
            ->assertOk()
            ->assertSee('minlength="8"', false)
            ->assertSee('pattern="[+\d\s()-]+"', false);

        $this->post(route('storefront.checkout.store'), [])
            ->assertSessionHasErrors([
                'phone',
                'first_name',
                'last_name',
                'address',
                'city',
                'postal_code',
                'delivery_method',
                'cart',
            ]);

        $this->withHeader('Accept', 'application/json')
            ->post(route('storefront.checkout.store'), [
                'phone' => 'abc12',
                'first_name' => 'Asha',
                'last_name' => 'Kaur',
                'address' => 'Street 1',
                'city' => 'Amritsar',
                'postal_code' => '143001',
                'delivery_method' => 'prepaid',
                'cart' => '[]',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'cart']);
    }

    public function test_checkout_coupon_validation_rejects_empty_code_and_cart(): void
    {
        $this->withHeader('Accept', 'application/json')
            ->post(route('storefront.checkout.coupon.validate'), [
                'code' => '   ',
                'cart' => [],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'cart']);
    }

    public function test_contact_inquiry_validates_all_fields_including_phone_and_message_length(): void
    {
        $this->from(route('storefront.contact'))
            ->post(route('storefront.contact.store'), [
                'name' => '',
                'phone' => 'abc',
                'email' => 'not-an-email',
                'message' => 'short',
            ])
            ->assertRedirect(route('storefront.contact').'#contact-inquiry')
            ->assertSessionHasErrors(['name', 'phone', 'email', 'message']);

        $this->withHeader('Accept', 'application/json')
            ->post(route('storefront.contact.store'), [
                'name' => 'Simran',
                'phone' => '12345',
                'email' => 'simran@example.com',
                'message' => 'Please share velvet suit sizing details.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_customer_auth_pages_enforce_validation_rules(): void
    {
        Customer::factory()->registered()->create([
            'email' => 'existing@example.com',
        ]);

        $this->post(route('customer.login.store'), [
            'email' => 'invalid-email',
            'password' => '',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->post(route('customer.register.store'), [
            'first_name' => '',
            'last_name' => '',
            'email' => 'existing@example.com',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ])->assertSessionHasErrors(['first_name', 'last_name', 'email', 'password']);

        $this->post(route('customer.password.email'), [
            'email' => 'bad-email',
        ])->assertSessionHasErrors(['email']);

        $this->post(route('customer.password.update'), [
            'token' => '',
            'email' => 'bad-email',
            'password' => 'short',
            'password_confirmation' => 'other',
        ])->assertSessionHasErrors(['token', 'email', 'password']);
    }

    public function test_customer_account_forms_validate_and_preserve_edit_address_errors(): void
    {
        $customer = Customer::factory()->registered()->create([
            'password' => 'StrongPass#2027',
        ]);
        $address = CustomerAddress::factory()->create([
            'customer_id' => $customer->getKey(),
            'recipient_name' => 'Simran Kaur',
            'address_line_1' => 'House 10, Model Town',
            'city' => 'Amritsar',
            'state' => 'Punjab',
            'postal_code' => '143001',
            'country' => 'India',
        ]);

        $this->actingAs($customer, 'customer')
            ->put(route('customer.profile.update'), [
                '_account_section' => 'profile',
                'first_name' => '',
                'last_name' => '',
                'email' => 'bad-email',
            ])
            ->assertSessionHasErrors(['first_name', 'last_name', 'email']);

        $this->actingAs($customer, 'customer')
            ->followingRedirects()
            ->from(route('customer.account'))
            ->put(route('customer.addresses.update', $address), [
                '_account_section' => 'addresses',
                '_editing_address_id' => $address->getKey(),
                'recipient_name' => 'Edited Name Kept',
                'address_line_1' => '',
                'city' => 'Amritsar',
                'state' => 'Punjab',
                'postal_code' => '143001',
                'country' => 'India',
            ])
            ->assertOk()
            ->assertSee('Edited Name Kept')
            ->assertSee('The address line 1 field is required.');

        $this->actingAs($customer, 'customer')
            ->post(route('customer.anonymize'), [
                '_account_section' => 'privacy',
                'current_password' => 'WrongPassword123',
            ])
            ->assertSessionHasErrors(['current_password']);
    }

    public function test_product_review_endpoint_enforces_validation_rules(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->published()->for($category)->create();

        $this->withHeader('Accept', 'application/json')
            ->post(route('storefront.products.reviews.store', ['product' => $product->slug]), [
                'reviewer_name' => '',
                'reviewer_email' => 'invalid-email',
                'order_number' => '',
                'rating' => 6,
                'body' => 'Too short',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'reviewer_name',
                'reviewer_email',
                'order_number',
                'rating',
                'body',
            ]);
    }
}
