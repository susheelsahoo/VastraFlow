<?php

namespace Tests\Feature;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\MediaOptimizer;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaOptimizationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_storefront_pages_apply_lazy_images_and_none_video_preload(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category)->create([
            'status' => ProductStatus::Published,
            'classification' => ProductClassification::Stitched,
            'published_at' => now(),
            'video_path' => 'products/videos/sample-reel.mp4',
        ]);
        ProductImage::factory()->for($product)->create([
            'path' => 'products/hero.webp',
            'sort_order' => 0,
        ]);
        ProductImage::factory()->for($product)->create([
            'path' => 'products/detail.webp',
            'sort_order' => 1,
        ]);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('id="qvVideo" preload="none"', false)
            ->assertSee('loading="lazy" decoding="async"', false);

        $this->get(route('storefront.products.show', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee('id="previewMainVideo" preload="none"', false)
            ->assertSee('loading="lazy" decoding="async"', false);
    }

    public function test_media_optimizer_stores_images_and_runs_artisan_command(): void
    {
        Storage::fake('public');

        $optimizer = app(MediaOptimizer::class);
        $upload = $optimizer->canConvertImages()
            ? UploadedFile::fake()->image('sample.png', 120, 120)
            : UploadedFile::fake()->createWithContent(
                'sample.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
            );

        $storedPath = $optimizer->storeOptimizedImage($upload, 'products', 'public', 1600, 82);
        Storage::disk('public')->assertExists($storedPath);
        if ($optimizer->canConvertImages()) {
            $this->assertStringEndsWith('.webp', $storedPath);
        }

        Storage::disk('public')->put('products/videos/sample.mp4', 'video-bytes');
        $optimizedVideoPath = $optimizer->optimizeStoredVideo('products/videos/sample.mp4', 'public');
        Storage::disk('public')->assertExists($optimizedVideoPath);

        $this->artisan('media:optimize')->assertSuccessful();
    }
}
