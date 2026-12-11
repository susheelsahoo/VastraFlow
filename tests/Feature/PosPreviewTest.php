<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PosPreviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_pos_login(): void
    {
        $this->get(route('pos.preview'))
            ->assertRedirectToRoute('pos.login');
    }

    public function test_administrator_can_view_pos_preview(): void
    {
        $administrator = User::factory()->admin()->create(['name' => 'Preview Administrator']);

        $response = $this->actingAs($administrator)->get(route('pos.preview'));

        $response->assertOk();
        $response->assertViewIs('pos.index');
        $response->assertSee('Gurniwaz Boutique POS');
        $response->assertSee('Preview Administrator');
        $response->assertSee('All stores');
        $response->assertSee('Client preview');
        $response->assertSee('no sale, payment, receipt, or inventory change is recorded');
        $response->assertSee('Scan barcode, enter SKU, or search products');
        $response->assertSee('Current sale');
        $response->assertSee('Tax');
        $response->assertSee('Pending rules');
        $response->assertSee('Preview payment');
    }
}
