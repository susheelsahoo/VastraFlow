<?php

namespace Tests\Feature\Storefront;

use App\Enums\PaymentStatus;
use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Services\RazorpayGateway;
use App\Services\RazorpayGatewayException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class RazorpayPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_captured_payment_is_verified_and_recorded_as_paid(): void
    {
        config([
            'services.razorpay.key_id' => 'rzp_test_store',
            'services.razorpay.key_secret' => 'test_secret',
        ]);
        $payment = $this->createPendingPayment();
        Http::fake([
            'api.razorpay.com/v1/payments/pay_test_123' => Http::response([
                'id' => 'pay_test_123',
                'order_id' => 'order_test_123',
                'amount' => 149900,
                'currency' => 'INR',
                'status' => 'captured',
            ]),
        ]);
        $signature = hash_hmac('sha256', 'order_test_123|pay_test_123', 'test_secret');

        $response = $this->postJson(route('storefront.checkout.razorpay.verify'), [
            'payment_id' => $payment->getKey(),
            'razorpay_order_id' => 'order_test_123',
            'razorpay_payment_id' => 'pay_test_123',
            'razorpay_signature' => $signature,
        ]);

        $response->assertOk()->assertJsonPath('verified', true);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame('confirmed', $payment->order->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $response->assertSessionHas('order_number', 'GNW-TESTORDER123');
        $response->assertSessionHas('payment_status', 'paid');
        $response->assertSessionHas('payment_reference', 'pay_test_123');
    }

    public function test_failed_payment_callback_marks_payment_and_order_failed(): void
    {
        $payment = $this->createPendingPayment();

        $this->postJson(route('storefront.checkout.razorpay.failed'), [
            'payment_id' => $payment->getKey(),
            'razorpay_order_id' => 'order_test_123',
            'error_description' => 'Payment failed via failure@razorpay',
        ])->assertOk()->assertJsonPath('recorded', true);

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame('payment_failed', $payment->order->fresh()->status);
        $this->assertNotNull($payment->fresh()->failed_at);
    }

    public function test_checkout_idempotency_key_prevents_duplicate_orders_and_double_payments(): void
    {
        config([
            'services.razorpay.key_id' => 'rzp_test_store',
            'services.razorpay.key_secret' => 'test_secret',
        ]);

        $store = Store::factory()->create(['is_active' => true]);
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::query()->create([
            'category_id' => $category->getKey(),
            'name' => 'Idempotent Suit',
            'slug' => 'idempotent-suit',
            'classification' => ProductClassification::Stitched->value,
            'status' => ProductStatus::Published->value,
            'price' => 1999.00,
            'published_at' => now(),
        ]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->getKey(),
            'sku' => 'IDEM-001',
            'barcode' => '999000000001',
            'size' => 'M',
            'colour' => 'Maroon',
            'is_active' => true,
        ]);
        Inventory::query()->create([
            'store_id' => $store->getKey(),
            'product_variant_id' => $variant->getKey(),
            'quantity_on_hand' => 5,
            'quantity_reserved' => 0,
        ]);

        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_idem_111',
                'amount' => 199900,
                'currency' => 'INR',
            ]),
            'api.razorpay.com/v1/payments/pay_idem_111' => Http::response([
                'id' => 'pay_idem_111',
                'order_id' => 'order_idem_111',
                'amount' => 199900,
                'currency' => 'INR',
                'status' => 'captured',
            ]),
        ]);

        $payload = [
            'email' => 'idem@example.test',
            'phone' => '+91 98765 43210',
            'first_name' => 'Simran',
            'last_name' => 'Gill',
            'address' => '100 Main St',
            'city' => 'Chandigarh',
            'postal_code' => '160009',
            'delivery_method' => 'prepaid',
            'idempotency_key' => '11111111-2222-4333-8444-555555555555',
            'cart' => json_encode([[
                'id' => $product->getKey(),
                'qty' => 1,
                'variant' => 'Maroon · M',
                'variant_id' => $variant->getKey(),
            ]]),
        ];

        $first = $this->postJson(route('storefront.checkout.store'), $payload)
            ->assertOk()
            ->assertJsonPath('razorpay_checkout.order_id', 'order_idem_111');

        $second = $this->postJson(route('storefront.checkout.store'), $payload)
            ->assertOk()
            ->assertJsonPath('razorpay_checkout.order_id', 'order_idem_111');

        $this->assertSame($first->json('razorpay_checkout.payment_id'), $second->json('razorpay_checkout.payment_id'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        Http::assertSentCount(1);

        $signature = hash_hmac('sha256', 'order_idem_111|pay_idem_111', 'test_secret');
        $this->postJson(route('storefront.checkout.razorpay.verify'), [
            'payment_id' => $first->json('razorpay_checkout.payment_id'),
            'razorpay_order_id' => 'order_idem_111',
            'razorpay_payment_id' => 'pay_idem_111',
            'razorpay_signature' => $signature,
        ])->assertOk()->assertJsonPath('verified', true);

        $third = $this->postJson(route('storefront.checkout.store'), $payload)
            ->assertOk()
            ->assertJsonPath('already_paid', true);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        Http::assertSentCount(2);

        $codPayload = [
            ...$payload,
            'delivery_method' => 'cod',
            'idempotency_key' => 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee',
        ];
        $this->post(route('storefront.checkout.store'), $codPayload)->assertRedirect(route('storefront.checkout'));
        $this->post(route('storefront.checkout.store'), $codPayload)->assertRedirect(route('storefront.checkout'));

        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_invalid_payment_signature_does_not_mark_payment_paid(): void
    {
        config([
            'services.razorpay.key_id' => 'rzp_test_store',
            'services.razorpay.key_secret' => 'test_secret',
        ]);
        $payment = $this->createPendingPayment();

        $this->postJson(route('storefront.checkout.razorpay.verify'), [
            'payment_id' => $payment->getKey(),
            'razorpay_order_id' => 'order_test_123',
            'razorpay_payment_id' => 'pay_test_123',
            'razorpay_signature' => str_repeat('0', 64),
        ])->assertUnprocessable()->assertJsonValidationErrors('payment');

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_order_creation_failure_logs_provider_details_without_credentials(): void
    {
        config([
            'services.razorpay.key_id' => 'rzp_test_store',
            'services.razorpay.key_secret' => 'test_secret',
        ]);
        $payment = $this->createPendingPayment();
        Http::preventStrayRequests();
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response([
                'error' => [
                    'code' => 'BAD_REQUEST_ERROR',
                    'description' => 'Authentication failed',
                    'source' => 'internal',
                    'step' => 'NA',
                    'reason' => 'invalid_credentials',
                ],
            ], 401, ['X-Razorpay-Request-Id' => 'req_test_123']),
        ]);
        Log::shouldReceive('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $this->assertSame('Razorpay API request failed.', $message);
                $this->assertSame('create_order', $context['operation']);
                $this->assertSame('test', $context['key_mode']);
                $this->assertSame(401, $context['provider_status']);
                $this->assertSame('BAD_REQUEST_ERROR', $context['provider_error_code']);
                $this->assertSame('Authentication failed', $context['provider_error_description']);
                $this->assertSame('req_test_123', $context['provider_request_id']);
                $this->assertTrue($context['key_id_configured']);
                $this->assertTrue($context['key_secret_configured']);
                $this->assertArrayNotHasKey('key_secret', $context);

                return true;
            });

        try {
            app(RazorpayGateway::class)->createOrder($payment->order);
            $this->fail('Razorpay order creation should fail for invalid credentials.');
        } catch (RazorpayGatewayException $exception) {
            $this->assertSame('Razorpay could not start the payment. Please try again.', $exception->getMessage());
        }
    }

    public function test_valid_capture_webhook_marks_matching_payment_paid(): void
    {
        config(['services.razorpay.webhook_secret' => 'webhook_test_secret']);
        $payment = $this->createPendingPayment();
        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_test_123',
                        'order_id' => 'order_test_123',
                        'amount' => 149900,
                        'currency' => 'INR',
                        'status' => 'captured',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $payload, 'webhook_test_secret');

        $this->call(
            'POST',
            route('storefront.checkout.razorpay.webhook'),
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
            ],
            content: $payload,
        )->assertOk()->assertJsonPath('received', true);

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
    }

    private function createPendingPayment(): Payment
    {
        $order = Order::query()->create([
            'order_number' => 'GNW-TESTORDER123',
            'customer_email' => 'buyer@example.com',
            'first_name' => 'Test',
            'last_name' => 'Buyer',
            'address' => '1 Test Road',
            'city' => 'Delhi',
            'postal_code' => '110001',
            'delivery_method' => 'prepaid',
            'status' => 'pending',
            'subtotal' => 1499.00,
            'total' => 1499.00,
        ]);

        return $order->payments()->create([
            'payment_method' => 'razorpay',
            'provider' => 'razorpay',
            'provider_reference' => 'order_test_123',
            'status' => PaymentStatus::Pending,
            'amount' => 1499.00,
            'currency' => 'INR',
        ]);
    }
}
