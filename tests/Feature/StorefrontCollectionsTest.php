<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorefrontCollectionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_home_and_collections_pages_use_category_images_and_slug_links(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create([
            'name' => 'Stitched Suits & Anarkalis',
            'slug' => 'stitched-suits-anarkalis',
            'image_path' => 'categories/stitched.jpg',
            'is_active' => true,
        ]);
        $collection = ProductCollection::factory()->create([
            'name' => 'Festive Edit',
            'is_active' => true,
        ]);
        $published = Product::factory()->published()->for($category)->create([
            'name' => 'Emerald Occasion Suit',
            'slug' => 'emerald-occasion-suit',
        ]);
        $published->collections()->attach($collection);
        ProductImage::factory()->for($published)->create([
            'path' => 'products/emerald-occasion.jpg',
            'sort_order' => 0,
        ]);

        $draftCategory = Category::factory()->create([
            'name' => 'Hidden Category',
            'slug' => 'hidden-category',
            'is_active' => false,
        ]);
        Product::factory()->published()->for($draftCategory)->create(['name' => 'Hidden Category Product']);
        Product::factory()->for($category)->create(['name' => 'Draft Occasion Suit']);

        $categoryUrl = route('storefront.collections.category', ['category' => $category->slug]);
        $imageUrl = Storage::disk('public')->url($category->image_path);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee($imageUrl, false)
            ->assertSee($categoryUrl, false)
            ->assertDontSee('Draft Occasion Suit')
            ->assertDontSee('Hidden Category Product');

        $this->get(route('storefront.collections'))
            ->assertOk()
            ->assertViewIs('storefront.collections')
            ->assertSee($imageUrl, false)
            ->assertSee($categoryUrl.'#collection-products', false)
            ->assertSee('Festive Edit')
            ->assertSee('Emerald Occasion Suit')
            ->assertDontSee('Draft Occasion Suit')
            ->assertDontSee('Hidden Category Product');
    }

    public function test_category_page_uses_slug_route_and_filters_catalogue_to_published_products(): void
    {
        $category = Category::factory()->create([
            'name' => 'Dresses & Co-ords',
            'slug' => 'dresses-co-ords',
            'is_active' => true,
        ]);
        Product::factory()->published()->for($category)->create(['name' => 'Blue Co-ord Set']);
        Product::factory()->for($category)->create(['name' => 'Unpublished Co-ord Set']);

        $this->get(route('storefront.collections.category', ['category' => $category->slug]))
            ->assertOk()
            ->assertViewIs('storefront.collections')
            ->assertViewHas('selectedCategory', $category->name)
            ->assertSee('Blue Co-ord Set')
            ->assertDontSee('Unpublished Co-ord Set')
            ->assertSee('Dresses &amp; Co-ords', false);
    }

    public function test_inactive_category_slug_returns_not_found(): void
    {
        $category = Category::factory()->create([
            'slug' => 'inactive-category',
            'is_active' => false,
        ]);

        $this->get(route('storefront.collections.category', ['category' => $category->slug]))
            ->assertNotFound();
    }
}
