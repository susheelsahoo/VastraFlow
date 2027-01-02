<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocalWhatsAppTestEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_test_url_reports_openwa_response_and_sends_to_normalized_number(): void
    {
        config([
            'services.openwa.endpoint' => 'https://sms.gurniwaz.in/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'sms.gurniwaz.in/api/sessions/test-session/messages/send-text' => Http::response([], 401),
        ]);

        $this->get(route('whatsapp.test.create'))->assertOk();

        $this->post(route('whatsapp.test.send'), ['phone' => '+91 99105 71209'])
            ->assertRedirect(route('whatsapp.test.create'))
            ->assertSessionHas('whatsapp_test_result', [
                'success' => false,
                'status' => 401,
                'message' => 'OpenWA rejected the request. Check the API key and session status.',
            ]);

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-API-Key', 'test-openwa-key')
            && $request['chatId'] === '919910571209@c.us');
    }

    public function test_start_action_reports_when_session_is_already_running(): void
    {
        config([
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session/start' => Http::response([
                'message' => 'Session is already started',
            ], 400),
        ]);

        $this->from(route('whatsapp.test.create'))
            ->post(route('whatsapp.test.start'))
            ->assertRedirect(route('whatsapp.test.create'))
            ->assertSessionHas('whatsapp_test_result', [
                'success' => false,
                'status' => 400,
                'message' => 'Session is already started',
            ]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://localhost:2785/api/sessions/test-session/start'
            && $request->hasHeader('X-API-Key', 'test-openwa-key'));
    }
}
