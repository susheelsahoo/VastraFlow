<?php

namespace Tests\Feature\Storefront;

use App\Enums\PaymentStatus;
use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RazorpayCheckoutTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function createPublishedProduct(float $price = 2999.00): array
    {
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::query()->create([
            'category_id' => $category->getKey(),
            'name' => 'Chocolate Paisley Winter Suit',
            'slug' => 'chocolate-paisley-winter-suit-test',
            'classification' => ProductClassification::Stitched->value,
            'status' => ProductStatus::Published->value,
            'price' => $price,
            'original_price' => 3500.00,
            'published_at' => now(),
        ]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->getKey(),
            'sku' => 'TEST-RZP-001',
            'barcode' => '200000000001',
            'size' => 'L',
            'colour' => 'Brown',
            'is_active' => true,
        ]);

        return [$product, $variant];
    }

    public function test_checkout_page_displays_razorpay_when_configured(): void
    {
        config([
            'services.razorpay.key_id' => 'rzp_test_samplekey',
            'services.razorpay.key_secret' => 'sample_secret_value',
        ]);

        $this->get(route('storefront.checkout'))
            ->assertOk()
            ->assertSee('Pay Now with Razorpay')
            ->assertSee('https://checkout.razorpay.com/v1/checkout.js');
    }

    public function test_razorpay_order_creation_and_signature_verification_and_failure(): void
    {
        config([
            'services.razorpay.key_id' => 'rzp_test_samplekey',
            'services.razorpay.key_secret' => 'sample_secret_value',
        ]);

        [$product, $variant] = $this->createPublishedProduct(2999.00);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::sequence()
                ->push([
                    'id' => 'order_RzpTest12345',
                    'entity' => 'order',
                    'amount' => 599800,
                    'currency' => 'INR',
                    'receipt' => 'GNW-TEST',
                    'status' => 'created',
                ], 200)
                ->push([
                    'id' => 'order_RzpFail67890',
                    'entity' => 'order',
                    'amount' => 299900,
                    'currency' => 'INR',
                ], 200),
        ]);

        $cartPayload = json_encode([[
            'id' => $product->getKey(),
            'qty' => 2,
            'variant' => 'Brown · L',
            'variant_id' => $variant->getKey(),
        ]]);

        $orderResp = $this->postJson(route('storefront.checkout.razorpay.order'), [
            'email' => 'buyer@example.test',
            'first_name' => 'Simran',
            'last_name' => 'Gill',
            'address' => '142 Sector 9-B',
            'city' => 'Chandigarh, PB',
            'postal_code' => '160009',
            'delivery_method' => 'prepaid',
            'cart' => $cartPayload,
        ]);

        $orderResp->assertOk()->assertJson([
            'razorpay_order_id' => 'order_RzpTest12345',
            'amount' => 599800,
            'currency' => 'INR',
            'key' => 'rzp_test_samplekey',
        ]);

        $orderId = $orderResp->json('order_id');
        $this->assertDatabaseHas('payments', [
            'order_id' => $orderId,
            'payment_method' => 'razorpay',
            'idempotency_key' => 'order_RzpTest12345',
            'status' => PaymentStatus::Pending->value,
            'amount' => 5998.00,
        ]);

        $this->postJson(route('storefront.checkout.razorpay.verify'), [
            'order_id' => $orderId,
            'razorpay_order_id' => 'order_RzpTest12345',
            'razorpay_payment_id' => 'pay_InvalidSig001',
            'razorpay_signature' => 'invalid_signature',
        ])->assertStatus(422);

        $razorpayPaymentId = 'pay_ValidTest999';
        $validSignature = hash_hmac('sha256', 'order_RzpTest12345|'.$razorpayPaymentId, 'sample_secret_value');

        $this->postJson(route('storefront.checkout.razorpay.verify'), [
            'order_id' => $orderId,
            'razorpay_order_id' => 'order_RzpTest12345',
            'razorpay_payment_id' => $razorpayPaymentId,
            'razorpay_signature' => $validSignature,
        ])->assertOk()->assertJson([
            'verified' => true,
        ]);

        $payment = Payment::query()->where('order_id', $orderId)->firstOrFail();
        $order = Order::query()->findOrFail($orderId);

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame($razorpayPaymentId, $payment->provider_reference);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('confirmed', $order->status);

        $failOrderResp = $this->postJson(route('storefront.checkout.razorpay.order'), [
            'email' => 'failbuyer@example.test',
            'first_name' => 'Asha',
            'last_name' => 'Kaur',
            'address' => '15 Mall Road',
            'city' => 'Amritsar, PB',
            'postal_code' => '143001',
            'delivery_method' => 'prepaid',
            'cart' => json_encode([[
                'id' => $product->getKey(),
                'qty' => 1,
                'variant' => 'Brown · L',
                'variant_id' => $variant->getKey(),
            ]]),
        ])->assertOk();

        $failOrderId = $failOrderResp->json('order_id');
        $this->postJson(route('storefront.checkout.razorpay.failed'), [
            'order_id' => $failOrderId,
            'razorpay_order_id' => 'order_RzpFail67890',
            'razorpay_payment_id' => 'pay_FailedTest1',
            'error_description' => 'Payment failed via failure@razorpay.',
        ])->assertOk()->assertJson(['recorded' => true]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $failOrderId,
            'status' => PaymentStatus::Failed->value,
            'provider_reference' => 'pay_FailedTest1',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $failOrderId,
            'status' => 'payment_failed',
        ]);
    }
}
