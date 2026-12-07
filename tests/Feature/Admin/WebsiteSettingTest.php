<?php

namespace Tests\Feature\Admin;

use App\Models\Store;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class WebsiteSettingTest extends TestCase
{
    use LazilyRefreshDatabase;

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
        $response->assertSee('Pending approval');
        $response->assertDontSee('api_secret');
    }

    public function test_administrator_updates_website_and_both_protected_stores_with_an_audit_record(): void
    {
        $administrator = User::factory()->admin()->create();
        $stores = $this->createProtectedStores();
        $websiteSetting = WebsiteSetting::factory()->create();

        $response = $this->actingAs($administrator)->put(
            route('admin.settings.update'),
            $this->validPayload($stores, [
                'business_name' => 'CMR Vastra',
                'contact_email' => 'SUPPORT@CMRVASTRA.EXAMPLE',
                'default_low_stock_threshold' => 9,
                'singleton_key' => 'unexpected-key',
                'payment_secret' => 'must-not-be-stored',
            ]),
        );

        $response->assertRedirectToRoute('admin.settings.edit');
        $this->assertDatabaseHas('website_settings', [
            'id' => $websiteSetting->id,
            'singleton_key' => WebsiteSetting::SINGLETON_KEY,
            'business_name' => 'CMR Vastra',
            'contact_email' => 'support@cmrvastra.example',
            'currency' => 'INR',
            'default_low_stock_threshold' => 9,
        ]);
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
    }

    public function test_update_rejects_unapproved_currency_and_incomplete_store_scope_without_changes(): void
    {
        $administrator = User::factory()->admin()->create();
        $stores = $this->createProtectedStores();
        $websiteSetting = WebsiteSetting::factory()->create(['business_name' => 'Original Name']);
        $payload = $this->validPayload($stores, [
            'business_name' => 'Changed Name',
            'currency' => 'USD',
        ]);
        $payload['stores'] = [$payload['stores'][0]];

        $response = $this->actingAs($administrator)->put(route('admin.settings.update'), $payload);

        $response->assertSessionHasErrors(['currency', 'stores']);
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
