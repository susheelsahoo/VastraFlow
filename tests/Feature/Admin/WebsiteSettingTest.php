<?php

namespace Tests\Feature\Admin;

use App\Models\Store;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteSettingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_default_website_brand_is_gurniwaz_boutique(): void
    {
        $websiteSetting = WebsiteSetting::current();

        $this->assertSame('Gurniwaz Boutique', $websiteSetting->business_name);
        $this->assertSame('INR', $websiteSetting->currency);
        $this->assertSame('Asia/Kolkata', $websiteSetting->timezone);
        $this->assertSame(5, $websiteSetting->default_low_stock_threshold);
        $this->assertTrue($websiteSetting->prices_include_gst);
        $this->assertSame(WebsiteSetting::DEFAULT_ORDER_STATUS, $websiteSetting->default_order_status);
        $this->assertTrue($websiteSetting->reserve_stock_on_order);
        $this->assertTrue($websiteSetting->deduct_stock_on_fulfilment);
        $this->assertTrue($websiteSetting->release_stock_on_cancellation);
        $this->assertSame('Gurniwaz Boutique', config('app.name'));
    }

    public function test_guest_is_redirected_to_staff_login(): void
    {
        $this->get(route('admin.settings.edit'))
            ->assertRedirectToRoute('admin.login');
    }

    public function test_inventory_manager_cannot_access_website_settings(): void
    {
        $inventoryManager = User::factory()->inventoryManager()->create();

        $this->actingAs($inventoryManager)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();
    }

    public function test_administrator_views_settings_and_pending_provider_decisions_with_escaped_content(): void
    {
        config([
            'services.razorpay.key_id' => 'rzp_test_do_not_display',
            'services.razorpay.key_secret' => 'test_secret_do_not_display',
            'services.razorpay.webhook_secret' => null,
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session' => Http::response([
                'id' => 'test-session',
                'status' => 'ready',
                'phone' => '919910571209',
                'pushName' => 'Gurniwaz',
                'engineLoaded' => true,
            ]),
        ]);
        $administrator = User::factory()->admin()->create();
        $this->createProtectedStores();
        WebsiteSetting::factory()->create([
            'business_name' => "CMR <script>alert('xss')</script>",
        ]);

        $response = $this->actingAs($administrator)->get(route('admin.settings.edit'));

        $response->assertOk();
        $response->assertViewIs('admin.settings.edit');
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
        $response->assertSee('Payment gateway');
        $response->assertSee('Razorpay checkout');
        $response->assertSee('Configured');
        $response->assertSee('Test');
        $response->assertSee('Not configured');
        $response->assertSee('Product prices include GST');
        $response->assertSee('Pending order with stock reservation');
        $response->assertSee('Pending approval');
        $response->assertSee('WhatsApp notifications');
        $response->assertSee('Connected');
        $response->assertSee('WhatsApp status: Connected. Open WhatsApp settings.');
        $response->assertSee('919910571209');
        $response->assertDontSee('api_secret');
        $response->assertDontSee('test_secret_do_not_display');
        $response->assertDontSee('rzp_test_do_not_display');
    }

    public function test_administrator_can_scan_qr_to_connect_whatsapp(): void
    {
        config([
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session' => Http::response([
                'id' => 'test-session',
                'status' => 'qr_ready',
                'engineLoaded' => true,
            ]),
            'localhost:2785/api/sessions/test-session/qr' => Http::response([
                'status' => 'qr_ready',
                'qrCode' => 'data:image/png;base64,ZmFrZQ==',
            ]),
        ]);

        $administrator = User::factory()->admin()->create();
        $response = $this->actingAs($administrator)->get(route('admin.settings.edit'));

        $response->assertOk()
            ->assertSee('Waiting for QR scan')
            ->assertSee('WhatsApp status: Waiting for QR scan. Open WhatsApp settings.')
            ->assertSee('Scan this QR code in WhatsApp')
            ->assertSee('data:image/png;base64,ZmFrZQ==', false)
            ->assertSee(route('admin.settings.whatsapp.connect'), false);
    }

    public function test_administrator_can_start_whatsapp_connection_from_settings(): void
    {
        config([
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session/start' => Http::response([
                'id' => 'test-session',
                'status' => 'initializing',
            ], 200),
        ]);

        $administrator = User::factory()->admin()->create();

        $this->actingAs($administrator)
            ->post(route('admin.settings.whatsapp.connect'))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success', 'OpenWA accepted the connection request. Refresh status in a few seconds.');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://localhost:2785/api/sessions/test-session/start'
            && $request->method() === 'POST'
            && $request->hasHeader('X-API-Key', 'test-openwa-key'));
    }

    public function test_administrator_updates_website_and_both_protected_stores_with_an_audit_record(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->admin()->create();
        $stores = $this->createProtectedStores();
        $websiteSetting = WebsiteSetting::factory()->create();

        $response = $this->actingAs($administrator)->put(
            route('admin.settings.update'),
            $this->validPayload($stores, [
                'business_name' => 'CMR Vastra',
                'contact_email' => 'SUPPORT@CMRVASTRA.EXAMPLE',
                'logo' => UploadedFile::fake()->image('gurniwaz-logo.png', 500, 300),
                'default_low_stock_threshold' => 9,
                'singleton_key' => 'unexpected-key',
                'payment_secret' => 'must-not-be-stored',
            ]),
        );

        $response->assertRedirectToRoute('admin.settings.edit');
        $websiteSetting->refresh();
        $this->assertDatabaseHas('website_settings', [
            'id' => $websiteSetting->id,
            'singleton_key' => WebsiteSetting::SINGLETON_KEY,
            'business_name' => 'CMR Vastra',
            'contact_email' => 'support@cmrvastra.example',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'default_low_stock_threshold' => 9,
            'prices_include_gst' => true,
            'default_order_status' => WebsiteSetting::DEFAULT_ORDER_STATUS,
            'reserve_stock_on_order' => true,
            'deduct_stock_on_fulfilment' => true,
            'release_stock_on_cancellation' => true,
        ]);
        $this->assertNotNull($websiteSetting->logo_path);
        Storage::disk('public')->assertExists($websiteSetting->logo_path);
        $this->assertDatabaseHas('stores', [
            'id' => $stores[0]->id,
            'code' => Store::STORE_ONE_CODE,
            'name' => 'CMR Store One',
            'receipt_footer' => 'Thank you for shopping with us.',
        ]);
        $this->assertDatabaseHas('stores', [
            'id' => $stores[1]->id,
            'code' => Store::STORE_TWO_CODE,
            'name' => 'CMR Store Two',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $administrator->id,
            'event' => 'website_settings.updated',
            'auditable_id' => $websiteSetting->id,
        ]);
        $this->assertDatabaseMissing('website_settings', ['singleton_key' => 'unexpected-key']);

        $this->actingAs($administrator)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('CMR Vastra');

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('<meta name="application-name" content="CMR Vastra">', false)
            ->assertSee(Storage::disk('public')->url($websiteSetting->logo_path), false);
    }

    public function test_update_rejects_unapproved_currency_and_incomplete_store_scope_without_changes(): void
    {
        $administrator = User::factory()->admin()->create();
        $stores = $this->createProtectedStores();
        $websiteSetting = WebsiteSetting::factory()->create(['business_name' => 'Original Name']);
        $payload = $this->validPayload($stores, [
            'business_name' => 'Changed Name',
            'currency' => 'USD',
            'timezone' => 'UTC',
            'country' => 'United States',
            'prices_include_gst' => '0',
            'default_order_status' => 'confirmed',
        ]);
        $payload['stores'] = [$payload['stores'][0]];

        $response = $this->actingAs($administrator)->put(route('admin.settings.update'), $payload);

        $response->assertSessionHasErrors([
            'country',
            'currency',
            'timezone',
            'prices_include_gst',
            'default_order_status',
            'stores',
        ]);
        $this->assertDatabaseHas('website_settings', [
            'id' => $websiteSetting->id,
            'business_name' => 'Original Name',
            'currency' => 'INR',
        ]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /** @return array{Store, Store} */
    private function createProtectedStores(): array
    {
        return [
            Store::factory()->create(['code' => Store::STORE_ONE_CODE, 'name' => 'Store 1']),
            Store::factory()->create(['code' => Store::STORE_TWO_CODE, 'name' => 'Store 2']),
        ];
    }

    /**
     * @param  array{Store, Store}  $stores
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $stores, array $overrides = []): array
    {
        return array_replace([
            'business_name' => 'CMR Clothing',
            'legal_name' => 'CMR Clothing Private Limited',
            'contact_email' => 'support@example.com',
            'contact_phone' => '+91 99999 99999',
            'website_url' => 'https://cmr.example',
            'address_line_1' => 'Main Road',
            'address_line_2' => 'Market Area',
            'city' => 'Bhubaneswar',
            'state' => 'Odisha',
            'postal_code' => '751001',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'default_low_stock_threshold' => 5,
            'prices_include_gst' => '1',
            'default_order_status' => WebsiteSetting::DEFAULT_ORDER_STATUS,
            'reserve_stock_on_order' => '1',
            'deduct_stock_on_fulfilment' => '1',
            'release_stock_on_cancellation' => '1',
            'meta_title' => 'CMR Clothing',
            'meta_description' => 'Ladies clothing from CMR Clothing.',
            'stores' => [
                [
                    'id' => $stores[0]->id,
                    'name' => 'CMR Store One',
                    'email' => 'store1@example.com',
                    'phone' => '+91 90000 00001',
                    'address_line_1' => 'Store One Road',
                    'address_line_2' => null,
                    'city' => 'Bhubaneswar',
                    'state' => 'Odisha',
                    'postal_code' => '751001',
                    'receipt_header' => 'CMR Store One',
                    'receipt_footer' => 'Thank you for shopping with us.',
                ],
                [
                    'id' => $stores[1]->id,
                    'name' => 'CMR Store Two',
                    'email' => 'store2@example.com',
                    'phone' => '+91 90000 00002',
                    'address_line_1' => 'Store Two Road',
                    'address_line_2' => null,
                    'city' => 'Bhubaneswar',
                    'state' => 'Odisha',
                    'postal_code' => '751002',
                    'receipt_header' => 'CMR Store Two',
                    'receipt_footer' => 'Thank you for shopping with us.',
                ],
            ],
        ], $overrides);
    }
}
