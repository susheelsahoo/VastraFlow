<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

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
            $response = $this->httpClient()
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => (int) round((float) $order->total * 100),
                    'currency' => 'INR',
                    'receipt' => $order->order_number,
                    'payment_capture' => 1,
                    'notes' => [
                        'order_number' => $order->order_number,
                    ],
                ])
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            $this->logFailure('create_order', $exception, [
                'order_number' => $order->order_number,
                'amount_paise' => (int) round((float) $order->total * 100),
                'currency' => 'INR',
            ]);
            throw new RazorpayGatewayException('Razorpay could not start the payment. Please try again.', previous: $exception);
        }

        $data = $response->json();
        if (! is_array($data) || ! is_string($data['id'] ?? null)) {
            Log::error('Razorpay returned an invalid order response.', [
                'operation' => 'create_order',
                'order_number' => $order->order_number,
                'provider_status' => $response->status(),
                'provider_request_id' => $response->header('X-Razorpay-Request-Id'),
                'key_mode' => $this->keyMode(),
            ]);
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
            $data = $this->httpClient()
                ->get('https://api.razorpay.com/v1/payments/'.rawurlencode($paymentId))
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $exception) {
            $this->logFailure('fetch_payment', $exception);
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

    private function httpClient(): PendingRequest
    {
        $request = Http::withBasicAuth(
            (string) config('services.razorpay.key_id'),
            (string) config('services.razorpay.key_secret'),
        )
            ->connectTimeout(5)
            ->timeout(15);

        if (DIRECTORY_SEPARATOR === '\\' && defined('CURLSSLOPT_NATIVE_CA')) {
            // Use the OS certificate store on Windows so local antivirus/system root CAs validate cleanly.
            $request = $request->withOptions([
                'curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA],
            ]);
        }

        return $request;
    }

    /** @param array<string, scalar|null> $context */
    private function logFailure(
        string $operation,
        ConnectionException|RequestException $exception,
        array $context = [],
    ): void {
        $context = [
            'operation' => $operation,
            'key_mode' => $this->keyMode(),
            'key_id_configured' => filled(config('services.razorpay.key_id')),
            'key_secret_configured' => filled(config('services.razorpay.key_secret')),
            ...$context,
        ];

        if ($exception instanceof RequestException) {
            $context['provider_status'] = $exception->response->status();
            $context['provider_request_id'] = $exception->response->header('X-Razorpay-Request-Id');
            foreach (['code', 'description', 'source', 'step', 'reason'] as $field) {
                $value = $exception->response->json('error.'.$field);
                if (is_string($value)) {
                    $context['provider_error_'.$field] = Str::limit($value, 300);
                }
            }
        } else {
            $context['exception_class'] = $exception::class;
            $context['connection_error'] = Str::limit($exception->getMessage(), 300);
        }

        Log::error('Razorpay API request failed.', $context);
    }

    private function keyMode(): string
    {
        $keyId = (string) config('services.razorpay.key_id');

        return match (true) {
            str_starts_with($keyId, 'rzp_test_') => 'test',
            str_starts_with($keyId, 'rzp_live_') => 'live',
            default => 'unknown',
        };
    }
}
