<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class StorefrontPreviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_client_can_view_storefront_preview(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('storefront.index');
        $response->assertSee('GURNIWAZ');
        $response->assertSee('Client preview');
        $response->assertSee('orders, payments, and stock changes are not recorded');
        $response->assertSee('Client Care');
    }

    public function test_client_can_view_product_preview(): void
    {
        $response = $this->get(route('storefront.product', ['id' => 'asmaira-velvet-suit']));

        $response->assertOk();
        $response->assertViewIs('storefront.product');
        $response->assertSee('Ensemble Details');
        $response->assertSee('Client preview');
        $response->assertSee('Client Care');
    }

    public function test_client_can_view_checkout_preview_with_non_persistence_disclosure(): void
    {
        $response = $this->get(route('storefront.checkout'));

        $response->assertOk();
        $response->assertViewIs('storefront.checkout');
        $response->assertSee('Boutique Checkout Preview');
        $response->assertSee('no order is saved and no real payment is processed');
        $response->assertSee('Client Care');
    }
}
