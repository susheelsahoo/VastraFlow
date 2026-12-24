<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class RazorpayGateway
{
    public function isConfigured(): bool
    {
        return filled(config('services.razorpay.key_id'))
            && filled(config('services.razorpay.key_secret'));
    }

    /** @return array{id: string, amount: int, currency: string} */
    public function createOrder(Order $order): array
    {
        try {
            $response = Http::withBasicAuth(
                (string) config('services.razorpay.key_id'),
                (string) config('services.razorpay.key_secret'),
            )
                ->connectTimeout(3)
                ->timeout(10)
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => (int) round((float) $order->total * 100),
                    'currency' => 'INR',
                    'receipt' => $order->order_number,
                    'notes' => [
                        'order_number' => $order->order_number,
                    ],
                ])
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            throw new RazorpayGatewayException('Razorpay could not start the payment. Please try again.', previous: $exception);
        }

        $data = $response->json();
        if (! is_array($data) || ! is_string($data['id'] ?? null)) {
            throw new RazorpayGatewayException('Razorpay returned an invalid order response.');
        }

        return [
            'id' => $data['id'],
            'amount' => (int) ($data['amount'] ?? 0),
            'currency' => (string) ($data['currency'] ?? ''),
        ];
    }

    /** @return array<string, mixed> */
    public function fetchPayment(string $paymentId): array
    {
        try {
            $data = Http::withBasicAuth(
                (string) config('services.razorpay.key_id'),
                (string) config('services.razorpay.key_secret'),
            )
                ->connectTimeout(3)
                ->timeout(10)
                ->get('https://api.razorpay.com/v1/payments/'.rawurlencode($paymentId))
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $exception) {
            throw new RazorpayGatewayException('Razorpay payment status could not be checked. Please retry shortly.', previous: $exception);
        }

        if (! is_array($data)) {
            throw new RazorpayGatewayException('Razorpay returned an invalid payment response.');
        }

        return $data;
    }

    public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac(
            'sha256',
            $orderId.'|'.$paymentId,
            (string) config('services.razorpay.key_secret'),
        );

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');
        if ($secret === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }
}
