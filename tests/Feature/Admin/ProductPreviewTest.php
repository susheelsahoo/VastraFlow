<?php

namespace Tests\Feature\Admin;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ProductPreviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $product = Product::factory()->create();

        $this->get(route('admin.products.preview', $product))
            ->assertRedirectToRoute('admin.login');
    }

    public function test_inventory_manager_can_preview_a_real_catalogue_product(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->create([
            'name' => 'Nazaakat Velvet Evening Dress',
            'description' => 'A wine velvet evening dress with hand-finished accents.',
            'price' => '7790.00',
        ]);
        $variant = ProductVariant::factory()->for($product)->create([
            'sku' => 'GNB-NZ-L-WN',
            'size' => 'L',
            'colour' => 'Wine',
            'is_active' => true,
        ]);
        ProductImage::factory()->for($product)->create([
            'path' => 'products/nazaakat.jpg',
            'alt_text' => 'Nazaakat wine velvet dress',
        ]);
        Inventory::factory()->for($variant, 'variant')->for(Store::factory())->create([
            'quantity_on_hand' => 6,
            'quantity_reserved' => 1,
        ]);
        $mediumWine = ProductVariant::factory()->for($product)->create([
            'size' => 'M',
            'colour' => 'Wine',
            'is_active' => true,
        ]);
        Inventory::factory()->for($mediumWine, 'variant')->for(Store::factory())->create([
            'quantity_on_hand' => 0,
        ]);
        $mediumBlack = ProductVariant::factory()->for($product)->create([
            'size' => 'M',
            'colour' => 'Black',
            'is_active' => true,
        ]);
        Inventory::factory()->for($mediumBlack, 'variant')->for(Store::factory())->create([
            'quantity_on_hand' => 0,
        ]);

        $this->actingAs($manager)
            ->get(route('admin.products.preview', $product))
            ->assertOk()
            ->assertViewIs('storefront.product-preview')
            ->assertViewHas('product', fn (Product $viewProduct): bool => $viewProduct->is($product))
            ->assertSee('Nazaakat Velvet Evening Dress')
            ->assertSee('₹7,790.00')
            ->assertSee('Wine')
            ->assertSee('Black')
            ->assertSee('L')
            ->assertSee('M')
            ->assertSee('5 available across our boutiques')
            ->assertSee('data-variant-colour="Wine"', false)
            ->assertSee('data-variant-colour="Black"', false)
            ->assertSee('data-variant-size="L"', false)
            ->assertSee('data-variant-size="M"', false)
            ->assertSee('M — Out of stock')
            ->assertSee('Nazaakat wine velvet dress');
    }

    public function test_catalogue_list_includes_the_product_preview_link(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->create();

        $this->actingAs($manager)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee(route('admin.products.preview', $product), false)
            ->assertSee($product->name);
    }
}
