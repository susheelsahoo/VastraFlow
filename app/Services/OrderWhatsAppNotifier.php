<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OrderWhatsAppNotifier
{
    public function sendOrderConfirmation(Order $order): void
    {
        $this->sendOrderMessage($order, sprintf(
            'Hi %s, your order %s has been received. Total: ₹%s. Thank you for shopping with Gurniwaz!',
            trim($order->first_name.' '.$order->last_name),
            $order->order_number,
            number_format((float) $order->total, 2),
        ), 'order confirmation');
    }

    /** @return array{success: bool, status: int|null, message: string} */
    public function sendOrderStatusNotification(Order $order): array
    {
        $statusMessage = match ($order->status) {
            'pending' => 'has been received and is awaiting confirmation.',
            'confirmed' => 'has been confirmed.',
            'processing' => 'is now being processed.',
            'shipped' => 'has shipped'.($order->shipment?->tracking_number
                ? ' with tracking number '.$order->shipment->tracking_number.'.'
                : '.'),
            'delivered' => 'has been delivered.',
            'fulfilled' => 'has been completed.',
            'cancelled' => 'has been cancelled.',
            default => null,
        };

        if ($statusMessage === null) {
            return [
                'success' => false,
                'status' => null,
                'message' => 'There is no WhatsApp message for this order status.',
            ];
        }

        return $this->sendOrderMessage($order, sprintf(
            'Hi %s, your order %s %s Thank you for shopping with Gurniwaz!',
            trim($order->first_name.' '.$order->last_name),
            $order->order_number,
            $statusMessage,
        ), 'order '.$order->status.' notification');
    }

    /** @return array{success: bool, status: int|null, message: string} */
    private function sendOrderMessage(Order $order, string $text, string $notificationType): array
    {
        $phone = $this->normalizePhoneNumber(
            (string) ($order->customer_phone ?: $order->customer?->phone),
            (string) config('services.openwa.default_country_code', '91'),
        );

        if ($phone === null) {
            Log::warning('WhatsApp '.$notificationType.' was skipped because the order phone is missing or invalid.', [
                'order_id' => $order->getKey(),
            ]);

            return [
                'success' => false,
                'status' => null,
                'message' => 'No valid customer WhatsApp number is saved on this order.',
            ];
        }

        $result = $this->sendText($phone, $text);

        if (! $result['success']) {
            Log::warning('OpenWA '.$notificationType.' request failed.', [
                'order_id' => $order->getKey(),
                'status' => $result['status'],
            ]);
        }

        return $result;
    }

    /** @return array{success: bool, status: int|null, message: string} */
    public function sendTestMessage(string $phone): array
    {
        $normalizedPhone = $this->normalizePhoneNumber(
            $phone,
            (string) config('services.openwa.default_country_code', '91'),
        );

        if ($normalizedPhone === null) {
            return [
                'success' => false,
                'status' => null,
                'message' => 'Enter a valid phone number with country code, or a 10 digit local number.',
            ];
        }

        return $this->sendText(
            $normalizedPhone,
            'This is a test WhatsApp message from Gurniwaz order notifications.',
        );
    }

    /** @return array{success: bool, status: int|null, message: string} */
    private function sendText(string $phone, string $text): array
    {
        $apiKey = config('services.openwa.api_key');
        $endpoint = rtrim((string) config('services.openwa.endpoint'), '/');
        $sessionId = config('services.openwa.session_id');

        if (! filled($endpoint) || ! filled($apiKey) || ! filled($sessionId)) {
            return [
                'success' => false,
                'status' => null,
                'message' => 'OpenWA endpoint, API key, or session ID is not configured.',
            ];
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-API-Key' => $apiKey])
                ->connectTimeout(3)
                ->timeout(8)
                ->post($endpoint.'/'.rawurlencode($sessionId).'/messages/send-text', [
                    'chatId' => $phone.'@c.us',
                    'text' => $text,
                ]);

            return [
                'success' => $response->successful(),
                'status' => $response->status(),
                'message' => $response->successful()
                    ? 'OpenWA accepted the WhatsApp message.'
                    : 'OpenWA rejected the request. Check the API key and session status.',
            ];
        } catch (\Throwable $exception) {
            Log::warning('OpenWA WhatsApp request failed.', ['exception' => $exception::class]);

            return [
                'success' => false,
                'status' => null,
                'message' => 'Could not connect to OpenWA. Check that the service is running and reachable.',
            ];
        }
    }

    private function normalizePhoneNumber(string $phone, string $defaultCountryCode): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            $digits = preg_replace('/\D+/', '', $defaultCountryCode).$digits;
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 && ! str_starts_with($digits, '0')
            ? $digits
            : null;
    }
}
