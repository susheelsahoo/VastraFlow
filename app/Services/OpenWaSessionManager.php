<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenWaSessionManager
{
    /** @return array<string, mixed> */
    public function cachedOverview(): array
    {
        return Cache::remember($this->overviewCacheKey(), now()->addSeconds(15), fn (): array => $this->overview());
    }

    public function forgetCachedOverview(): void
    {
        Cache::forget($this->overviewCacheKey());
    }

    /** @return array<string, mixed> */
    public function overview(): array
    {
        $configuration = $this->connectionConfiguration();

        if ($configuration === null) {
            return [
                'configured' => false,
                'available' => false,
                'connected' => false,
                'status' => 'not_configured',
                'status_label' => 'Not configured',
                'phone' => null,
                'push_name' => null,
                'engine_loaded' => false,
                'last_error' => null,
                'qr_code' => null,
                'message' => 'Set the OpenWA endpoint, API key, and session ID in the environment configuration.',
            ];
        }

        try {
            $response = $this->request($configuration)
                ->get($configuration['url']);

            if (! $response->successful()) {
                return [
                    'configured' => true,
                    'available' => true,
                    'connected' => false,
                    'status' => 'unavailable',
                    'status_label' => 'Could not load status',
                    'phone' => null,
                    'push_name' => null,
                    'engine_loaded' => false,
                    'last_error' => null,
                    'qr_code' => null,
                    'message' => $this->responseMessage($response->status()),
                    'http_status' => $response->status(),
                ];
            }

            $session = $response->json();
            if (! is_array($session)) {
                throw new \UnexpectedValueException('OpenWA returned an invalid session response.');
            }

            $status = is_string($session['status'] ?? null) ? $session['status'] : 'unknown';
            $qrCode = null;

            if ($status !== 'ready') {
                $qrResponse = $this->request($configuration)
                    ->get($configuration['url'].'/qr');
                $qrPayload = $qrResponse->successful() ? $qrResponse->json() : null;
                $qrCode = is_array($qrPayload) && is_string($qrPayload['qrCode'] ?? null)
                    ? $qrPayload['qrCode']
                    : null;
            }

            return [
                'configured' => true,
                'available' => true,
                'connected' => $status === 'ready',
                'status' => $status,
                'status_label' => $this->statusLabel($status),
                'phone' => $session['phone'] ?? null,
                'push_name' => $session['pushName'] ?? null,
                'engine_loaded' => (bool) ($session['engineLoaded'] ?? false),
                'last_error' => $session['lastError'] ?? null,
                'qr_code' => $qrCode,
                'message' => null,
            ];
        } catch (\Throwable $exception) {
            Log::warning('OpenWA session status request failed.', ['exception' => $exception::class]);

            return [
                'configured' => true,
                'available' => false,
                'connected' => false,
                'status' => 'unavailable',
                'status_label' => 'Service unavailable',
                'phone' => null,
                'push_name' => null,
                'engine_loaded' => false,
                'last_error' => null,
                'qr_code' => null,
                'message' => 'Could not connect to OpenWA. Check that the service is running and reachable.',
            ];
        }
    }

    /** @return array{success: bool, status: int|null, message: string} */
    public function startSession(bool $relink = false): array
    {
        $this->forgetCachedOverview();
        $configuration = $this->connectionConfiguration();

        if ($configuration === null) {
            return [
                'success' => false,
                'status' => null,
                'message' => 'OpenWA endpoint, API key, or session ID is not configured.',
            ];
        }

        try {
            $url = $configuration['url'].'/start'.($relink ? '?relink=true' : '');
            $response = $this->request($configuration, timeout: 30)->post($url);
            $payload = $response->json();
            $message = is_array($payload)
                ? ($payload['message'] ?? $payload['error'] ?? null)
                : null;

            return [
                'success' => $response->successful(),
                'status' => $response->status(),
                'message' => is_string($message) && $message !== ''
                    ? $message
                    : ($response->successful()
                        ? 'OpenWA accepted the connection request. Refresh status in a few seconds.'
                        : $this->responseMessage($response->status())),
            ];
        } catch (\Throwable $exception) {
            Log::warning('OpenWA session start request failed.', ['exception' => $exception::class]);

            return [
                'success' => false,
                'status' => null,
                'message' => 'Could not connect to OpenWA. Check that the service is running and reachable.',
            ];
        }
    }

    /** @param array{url: string, api_key: string} $configuration */
    private function request(array $configuration, int $timeout = 8): PendingRequest
    {
        return Http::acceptJson()
            ->withHeaders(['X-API-Key' => $configuration['api_key']])
            ->connectTimeout(3)
            ->timeout($timeout);
    }

    /** @return array{url: string, api_key: string}|null */
    private function connectionConfiguration(): ?array
    {
        $endpoint = rtrim((string) config('services.openwa.endpoint'), '/');
        $apiKey = config('services.openwa.api_key');
        $sessionId = config('services.openwa.session_id');

        if (! filled($endpoint) || ! filled($apiKey) || ! filled($sessionId)) {
            return null;
        }

        return [
            'url' => $endpoint.'/'.rawurlencode((string) $sessionId),
            'api_key' => (string) $apiKey,
        ];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'ready' => 'Connected',
            'created' => 'Created',
            'initializing' => 'Connecting',
            'qr_ready' => 'Waiting for QR scan',
            'authenticating' => 'Authenticating',
            'disconnected' => 'Disconnected',
            'action_required' => 'Action required',
            'failed' => 'Connection failed',
            default => str($status)->headline()->toString(),
        };
    }

    private function responseMessage(int $status): string
    {
        return match ($status) {
            401 => 'OpenWA rejected the API key (HTTP 401).',
            403 => 'The API key does not have permission to view or connect this session (HTTP 403).',
            404 => 'The configured OpenWA session was not found (HTTP 404).',
            default => 'OpenWA returned HTTP '.$status.'.',
        };
    }

    private function overviewCacheKey(): string
    {
        return 'openwa.session.overview.'.sha1(implode('|', [
            (string) config('services.openwa.endpoint'),
            (string) config('services.openwa.session_id'),
        ]));
    }
}
