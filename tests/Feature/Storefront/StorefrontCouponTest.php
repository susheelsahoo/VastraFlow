<?php

namespace Tests\Feature\Storefront;

use App\Models\Coupon;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StorefrontCouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_admin_coupon_returns_discount_from_server_product_prices(): void
    {
        $coupon = $this->createCoupon();
        $product = Product::factory()->published()->create(['price' => 2000.00]);

        $this->postJson(route('storefront.checkout.coupon.validate'), [
            'code' => strtolower($coupon->code),
            'cart' => [['id' => $product->getKey(), 'qty' => 2]],
        ])->assertOk()
            ->assertJsonPath('code', 'WELCOME20')
            ->assertJsonPath('subtotal', 4000)
            ->assertJsonPath('discount_amount', 800)
            ->assertJsonPath('total', 3200);
    }

    public function test_inactive_admin_coupon_returns_422_and_is_not_applied(): void
    {
        $coupon = $this->createCoupon(['is_active' => false]);
        $product = Product::factory()->published()->create(['price' => 2000.00]);

        $this->postJson(route('storefront.checkout.coupon.validate'), [
            'code' => $coupon->code,
            'cart' => [['id' => $product->getKey(), 'qty' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('promo_code');

        $this->assertSame(0, $coupon->fresh()->usage_count);
    }

    public function test_coupon_usage_limit_returns_422_when_admin_limit_is_reached(): void
    {
        $coupon = $this->createCoupon([
            'usage_limit' => 1,
        ]);
        $coupon->increment('usage_count');
        $product = Product::factory()->published()->create(['price' => 2000.00]);

        $this->postJson(route('storefront.checkout.coupon.validate'), [
            'code' => $coupon->code,
            'cart' => [['id' => $product->getKey(), 'qty' => 1]],
        ])->assertUnprocessable()
            ->assertJsonPath('errors.promo_code.0', 'This promo code has reached its usage limit.');
    }

    public function test_checkout_applies_coupon_discount_to_order_and_payment_amount(): void
    {
        config([
            'services.openwa.endpoint' => 'https://sms.gurniwaz.in/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'sms.gurniwaz.in/api/sessions/test-session/messages/send-text' => Http::response([], 200),
        ]);

        $coupon = $this->createCoupon();
        $product = Product::factory()->published()->create(['price' => 2000.00]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->getKey(),
            'is_active' => true,
        ]);
        Inventory::factory()->for($variant, 'variant')->for(Store::factory())->create([
            'quantity_on_hand' => 5,
            'quantity_reserved' => 0,
        ]);

        $this->post(route('storefront.checkout.store'), [
            'email' => 'coupon.shopper@example.com',
            'phone' => '99105 71209',
            'first_name' => 'Asha',
            'last_name' => 'Kaur',
            'address' => '15 Model Town',
            'city' => 'Jalandhar, PB',
            'postal_code' => '144003',
            'delivery_method' => 'cod',
            'promo_code' => $coupon->code,
            'cart' => json_encode([[
                'id' => $product->getKey(),
                'variant_id' => $variant->getKey(),
                'qty' => 1,
            ]], JSON_THROW_ON_ERROR),
        ])->assertRedirect(route('storefront.checkout'));

        $this->assertDatabaseHas('orders', [
            'coupon_id' => $coupon->getKey(),
            'subtotal' => 2000.00,
            'discount_amount' => 400.00,
            'total' => 1600.00,
        ]);
        $this->assertDatabaseHas('payments', [
            'payment_method' => 'cod',
            'amount' => 1600.00,
        ]);
        $this->assertSame(1, $coupon->fresh()->usage_count);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sms.gurniwaz.in/api/sessions/test-session/messages/send-text'
            && $request->hasHeader('X-API-Key', 'test-openwa-key')
            && $request['chatId'] === '919910571209@c.us'
            && str_contains($request['text'], 'GNW-'));
    }

    private function createCoupon(array $overrides = []): Coupon
    {
        return Coupon::query()->create(array_merge([
            'code' => 'WELCOME20',
            'name' => 'Welcome 20 percent',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'minimum_order_amount' => 500,
            'maximum_discount_amount' => null,
            'usage_limit' => 20,
            'per_customer_limit' => 1,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ], $overrides));
    }
}
