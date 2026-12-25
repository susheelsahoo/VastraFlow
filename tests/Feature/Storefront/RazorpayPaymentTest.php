<?php

namespace Tests\Feature\Storefront;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
