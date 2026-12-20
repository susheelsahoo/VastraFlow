<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PosPreviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_pos_login(): void
    {
        $this->get(route('pos.register'))
            ->assertRedirectToRoute('pos.login');
    }

    public function test_administrator_can_view_live_pos_register(): void
    {
        Store::factory()->create(['code' => Store::STORE_ONE_CODE, 'name' => 'Store Noida', 'is_active' => true]);
        $administrator = User::factory()->admin()->create(['name' => 'Preview Administrator']);

        $response = $this->actingAs($administrator)->get(route('pos.register'));

        $response->assertOk();
        $response->assertViewIs('pos.index');
        $response->assertSee('Gurniwaz Boutique POS');
        $response->assertSee('Preview Administrator');
        $response->assertSee('Selling from');
        $response->assertSee('Store Noida');
        $response->assertSee('Live POS');
        $response->assertDontSee('Client preview');
        $response->assertDontSee('no sale, payment, receipt, or inventory change is recorded');
        $response->assertSee('Admin discount');
        $response->assertSee('Recent sales');
        $response->assertSee('Scan barcode, enter SKU, or search products');
        $response->assertSee('Current sale');
        $response->assertSee('Tax');
        $response->assertSee('Complete sale');
    }
}
