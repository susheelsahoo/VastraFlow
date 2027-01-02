<?php

namespace Tests\Feature;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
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
        $response->assertSee('Shopping Bag');
        $response->assertSee('Apply an active store promo code at checkout');
        $response->assertDontSee('GURNIWAZ10');
        $response->assertSee('Client Care');
    }

    public function test_client_can_view_product_preview(): void
    {
        $response = $this->get(route('storefront.product', ['id' => 'asmaira-velvet-suit']));

        $response->assertOk();
        $response->assertViewIs('storefront.product');
        $response->assertSee('Ensemble Details');
        $response->assertSee('Shopping Bag');
        $response->assertSee('Client Care');
    }

    public function test_client_can_view_checkout_preview_with_non_persistence_disclosure(): void
    {
        $response = $this->get(route('storefront.checkout'));

        $response->assertOk();
        $response->assertViewIs('storefront.checkout');
        $response->assertSee('Delivery &amp; Payment', false);
        $response->assertSee('Prepaid orders are paid securely through Razorpay.');
        $response->assertSee('Client Care');
    }

    public function test_storefront_catalogue_json_returns_only_published_products_with_image_name_and_price(): void
    {
        $category = Category::factory()->create(['name' => 'Festive Suits', 'is_active' => true]);

        $publishedProduct = Product::factory()
            ->published()
            ->for($category)
            ->create([
                'name' => 'Zariya Organza Suit',
                'slug' => 'zariya-organza-suit',
                'price' => 3899.00,
                'original_price' => 4599.00,
            ]);

        ProductImage::factory()
            ->for($publishedProduct)
            ->create([
                'path' => 'products/zariya.jpg',
                'sort_order' => 0,
            ]);

        Product::factory()
            ->for($category)
            ->create([
                'name' => 'Hidden Draft Suit',
            ]);

        $response = $this->getJson(route('storefront.catalogue'));

        $response->assertOk();
        $response->assertJsonCount(1, 'categories');
        $response->assertJsonPath('categories.0.name', 'Festive Suits');
        $response->assertJsonPath('categories.0.productsCount', 1);
        $response->assertJsonPath('categories.0.image', Storage::disk('public')->url('products/zariya.jpg'));
        $response->assertJsonCount(1, 'products');
        $response->assertJsonPath('products.0.name', 'Zariya Organza Suit');
        $response->assertJsonPath('products.0.price', 3899);
        $response->assertJsonPath('products.0.compareAt', 4599);
        $response->assertJsonPath('products.0.image', Storage::disk('public')->url('products/zariya.jpg'));
        $response->assertJsonPath('products.0.gallery.0', Storage::disk('public')->url('products/zariya.jpg'));
        $response->assertJsonMissing(['name' => 'Hidden Draft Suit']);
    }

    public function test_client_can_navigate_to_stitched_and_unstitched_page(): void
    {
        $category = Category::factory()->create(['is_active' => true]);

        Product::factory()->published()->for($category)->create([
            'name' => 'Ready Stitched Dress',
            'classification' => ProductClassification::Stitched,
        ]);
        Product::factory()->published()->for($category)->create([
            'name' => 'Unstitched Punjabi Suit',
            'classification' => ProductClassification::Unstitched,
        ]);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee(route('storefront.stitched-unstitched'), false);

        $this->get(route('storefront.stitched-unstitched'))
            ->assertOk()
            ->assertViewIs('storefront.stitched-unstitched')
            ->assertSee('Stitched &amp; Unstitched Dresses', false)
            ->assertSee('Stitched (1)')
            ->assertSee('Unstitched (1)')
            ->assertSee('Ready Stitched Dress')
            ->assertSee('Unstitched Punjabi Suit');
    }

    public function test_client_can_view_all_collections_page(): void
    {
        $category = Category::factory()->create(['name' => 'Winter Suits', 'is_active' => true]);
        $collection = ProductCollection::factory()->create(['name' => 'Winter Edit', 'is_active' => true]);
        $product = Product::factory()->published()->for($category)->create([
            'name' => 'Paisley Winter Suit',
        ]);
        $product->collections()->attach($collection);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee(route('storefront.collections'), false);

        $this->get(route('storefront.collections'))
            ->assertOk()
            ->assertViewIs('storefront.collections')
            ->assertSee('All Collections')
            ->assertSee('Winter Suits')
            ->assertSee('Winter Edit')
            ->assertSee('Paisley Winter Suit');
    }

    public function test_client_can_navigate_to_home_and_contact_page(): void
    {
        $festiveCategory = Category::factory()->create([
            'name' => 'Festive Ensembles',
            'slug' => 'festive-ensembles',
            'is_active' => true,
        ]);
        Category::factory()->create([
            'name' => 'Stitched',
            'slug' => 'stitched',
            'is_active' => true,
        ]);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Home')
            ->assertSee('Festive Ensembles')
            ->assertSee(route('storefront.collections.category', ['category' => $festiveCategory->slug]), false)
            ->assertSee('Contact Us')
            ->assertSee(route('storefront.contact'), false)
            ->assertDontSee('Pakistani Edit');

        $this->get(route('storefront.collections.category', ['category' => 'stitched']))
            ->assertOk()
            ->assertViewIs('storefront.collections')
            ->assertSee('Filtered Collection')
            ->assertSee('Stitched')
            ->assertDontSee('Signature Boutique Edits');

        $this->get(route('storefront.contact'))
            ->assertOk()
            ->assertViewIs('storefront.contact')
            ->assertSee('Contact Us')
            ->assertSee('Client Inquiry');
    }

    public function test_footer_displays_menu_collections_and_client_care_policies_without_client_preview_label(): void
    {
        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertDontSee('Client Preview Storefront.')
            ->assertSee('Return Policy')
            ->assertSee('Privacy Policy')
            ->assertSee('Terms &amp; Conditions', false)
            ->assertSee(route('storefront.return-policy'), false)
            ->assertSee(route('storefront.privacy-policy'), false)
            ->assertSee(route('storefront.terms'), false);

        $this->get(route('storefront.privacy-policy'))
            ->assertOk()
            ->assertViewIs('storefront.policy')
            ->assertSee('Privacy Policy');

        $this->get(route('storefront.terms'))
            ->assertOk()
            ->assertViewIs('storefront.policy')
            ->assertSee('Terms &amp; Conditions', false);

        $this->get(route('storefront.return-policy'))
            ->assertOk()
            ->assertViewIs('storefront.policy')
            ->assertSee('Return Policy');
    }

    public function test_legacy_product_query_route_redirects_to_published_product_page(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category)->create([
            'status' => ProductStatus::Published,
            'published_at' => now(),
        ]);

        $this->get(route('storefront.product', ['id' => $product->getKey()]))
            ->assertRedirect(route('storefront.products.show', ['slug' => $product->slug]));
    }

    public function test_checkout_page_shows_whatsapp_updates_field_instead_of_demo_email(): void
    {
        $this->get(route('storefront.checkout'))
            ->assertOk()
            ->assertSee('WhatsApp Updates')
            ->assertSee('Enter your WhatsApp number')
            ->assertDontSee('Contact Email / WhatsApp Updates')
            ->assertDontSee('simran.kaur@example.com');
    }

    public function test_guest_can_place_order_with_whatsapp_number_only(): void
    {
        $store = \App\Models\Store::factory()->create(['is_active' => true]);
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category)->create([
            'status' => ProductStatus::Published,
            'price' => 2499.00,
            'published_at' => now(),
        ]);
        $variant = \App\Models\ProductVariant::factory()->for($product)->create([
            'colour' => 'Maroon',
            'size' => 'M',
            'is_active' => true,
        ]);
        \App\Models\Inventory::query()->create([
            'store_id' => $store->getKey(),
            'product_variant_id' => $variant->getKey(),
            'quantity_on_hand' => 5,
            'quantity_reserved' => 0,
            'reorder_level' => 1,
        ]);

        $this->post(route('storefront.checkout.store'), [
            'phone' => '+91 98765 43210',
            'first_name' => 'Kuldeep',
            'last_name' => 'Singh',
            'address' => 'House 12, Model Town',
            'city' => 'Amritsar',
            'postal_code' => '143001',
            'delivery_method' => 'cod',
            'cart' => json_encode([[
                'id' => $product->getKey(),
                'qty' => 1,
                'variant_id' => $variant->getKey(),
            ]]),
        ])->assertRedirect(route('storefront.checkout'))
            ->assertSessionHas('order_phone', '+91 98765 43210');

        $this->assertDatabaseHas('orders', [
            'customer_phone' => '+91 98765 43210',
            'customer_email' => null,
            'first_name' => 'Kuldeep',
        ]);
    }
}
