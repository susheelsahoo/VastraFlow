<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayService
{
    public function keyId(): string
    {
        return trim((string) config('services.razorpay.key_id', ''));
    }

    public function keySecret(): string
    {
        return trim((string) config('services.razorpay.key_secret', ''));
    }

    public function isConfigured(): bool
    {
        return $this->keyId() !== '' && $this->keySecret() !== '';
    }

    /**
     * Create a server-side Razorpay order for the exact authoritative order amount in paise.
     *
     * @param  array<string, scalar>  $notes
     * @return array<string, mixed>
     */
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Razorpay credentials are not configured.');
        }

        if ($amountPaise < 100) {
            throw new RuntimeException('Order amount must be at least ₹1.00 for online payment.');
        }

        $http = Http::withBasicAuth($this->keyId(), $this->keySecret())
            ->acceptJson()
            ->timeout(15);

        if (DIRECTORY_SEPARATOR === '\\' && defined('CURLSSLOPT_NATIVE_CA')) {
            // Use the OS certificate store on Windows so local antivirus/system root CAs validate cleanly.
            $http = $http->withOptions([
                'curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA],
            ]);
        }

        $response = $http->post('https://api.razorpay.com/v1/orders', [
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => $receipt,
            'payment_capture' => 1,
            'notes' => $notes,
        ]);

        if (! $response->successful()) {
            $errorDescription = $response->json('error.description')
                ?? 'Unable to initiate Razorpay payment right now. Please try again.';

            throw new RuntimeException((string) $errorDescription);
        }

        $payload = $response->json();
        if (! is_array($payload) || empty($payload['id'])) {
            throw new RuntimeException('Unexpected response from Razorpay order service.');
        }

        return $payload;
    }

    /**
     * Verify Razorpay Standard Checkout callback signature using HMAC-SHA256.
     */
    public function verifyPaymentSignature(
        string $razorpayOrderId,
        string $razorpayPaymentId,
        string $razorpaySignature,
    ): bool {
        if (! $this->isConfigured() || $razorpayOrderId === '' || $razorpayPaymentId === '' || $razorpaySignature === '') {
            return false;
        }

        $expectedSignature = hash_hmac(
            'sha256',
            $razorpayOrderId.'|'.$razorpayPaymentId,
            $this->keySecret(),
        );

        return hash_equals($expectedSignature, $razorpaySignature);
    }
}
