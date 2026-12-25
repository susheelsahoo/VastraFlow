<?php

namespace Tests\Feature\Admin;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductVideoUploadTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_non_catalogue_staff_cannot_upload_product_video(): void
    {
        $cashier = User::factory()->create(['role' => UserRole::CashierStoreOne]);
        $chunk = UploadedFile::fake()->createWithContent('clip.part', 'mp4-chunk');

        $this->actingAs($cashier)
            ->postJson(route('admin.products.video-upload'), [
                'upload_id' => 'a1b2c3d4e5f6a1b2c3d4',
                'chunk_index' => 0,
                'total_chunks' => 1,
                'extension' => 'mp4',
                'chunk' => $chunk,
            ])
            ->assertForbidden();
    }

    public function test_inventory_manager_can_chunk_upload_and_attach_and_remove_product_video(): void
    {
        Storage::fake('public');

        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create(['is_active' => true]);
        $storeOne = Store::factory()->create(['code' => Store::STORE_ONE_CODE, 'is_active' => true]);
        $storeTwo = Store::factory()->create(['code' => Store::STORE_TWO_CODE, 'is_active' => true]);

        $mp4Bytes = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08mdat".str_repeat('A', 64);
        $firstHalf = substr($mp4Bytes, 0, 32);
        $secondHalf = substr($mp4Bytes, 32);
        $uploadId = '1234567890abcdef1234567890abcdef';

        $this->actingAs($manager)
            ->postJson(route('admin.products.video-upload'), [
                'upload_id' => $uploadId,
                'chunk_index' => 1,
                'total_chunks' => 2,
                'extension' => 'mp4',
                'chunk' => UploadedFile::fake()->createWithContent('part1.part', $secondHalf),
            ])
            ->assertOk()
            ->assertJson(['complete' => false, 'chunk_index' => 1]);

        $finalChunkResponse = $this->actingAs($manager)
            ->postJson(route('admin.products.video-upload'), [
                'upload_id' => $uploadId,
                'chunk_index' => 0,
                'total_chunks' => 2,
                'extension' => 'mp4',
                'chunk' => UploadedFile::fake()->createWithContent('part0.part', $firstHalf),
            ])
            ->assertOk()
            ->assertJson(['complete' => true]);

        $tmpVideoPath = (string) $finalChunkResponse->json('path');
        $this->assertStringStartsWith('products/videos/tmp/', $tmpVideoPath);
        Storage::disk('public')->assertExists($tmpVideoPath);

        $this->actingAs($manager)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Royal Bridal Suit',
            'price' => '4999.00',
            'original_price' => '5999.00',
            'classification' => ProductClassification::Stitched->value,
            'uploaded_video_path' => $tmpVideoPath,
            'variants' => [[
                'sku' => 'GNW-VID-01',
                'barcode' => '8909000000001',
                'size' => 'M',
                'colour' => 'Maroon',
                'quantities' => [
                    $storeOne->id => 5,
                    $storeTwo->id => 4,
                ],
            ]],
            'images' => [UploadedFile::fake()->createWithContent(
                'suit.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
            )],
            'image_alt_texts' => ['Royal Bridal Suit front'],
        ])->assertRedirect();

        $product = Product::query()->where('slug', 'royal-bridal-suit')->firstOrFail();
        $savedVideoPath = (string) $product->video_path;
        $this->assertStringStartsWith('products/videos/', $savedVideoPath);
        $this->assertStringNotContainsString('/tmp/', $savedVideoPath);
        Storage::disk('public')->assertMissing($tmpVideoPath);
        Storage::disk('public')->assertExists($savedVideoPath);

        $product->update([
            'status' => ProductStatus::Published,
            'published_at' => now(),
        ]);

        $this->get(route('storefront.products.show', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee('id="previewMainImage"', false)
            ->assertSee('id="previewVideoStage" hidden', false)
            ->assertSee('id="previewMainVideo"', false)
            ->assertSee('id="previewVideoToggle"', false)
            ->assertSee('id="previewMediaPrev"', false)
            ->assertSee('id="previewMediaNext"', false)
            ->assertSee(Storage::disk('public')->url($savedVideoPath), false);

        $this->getJson(route('storefront.catalogue'))
            ->assertOk()
            ->assertJsonPath('products.0.video', Storage::disk('public')->url($savedVideoPath));

        $variant = ProductVariant::query()->where('product_id', $product->id)->firstOrFail();
        $image = ProductImage::query()->where('product_id', $product->id)->firstOrFail();

        $this->actingAs($manager)->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'price' => '4999.00',
            'original_price' => '5999.00',
            'classification' => ProductClassification::Stitched->value,
            'status' => ProductStatus::Published->value,
            'remove_video' => '1',
            'inventory_note' => 'Removing product video.',
            'image_sort_order' => [$image->id => 0],
            'variants' => [[
                'id' => $variant->id,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'size' => $variant->size,
                'colour' => $variant->colour,
                'quantities' => [
                    $storeOne->id => 5,
                    $storeTwo->id => 4,
                ],
            ]],
        ])->assertRedirect();

        $product->refresh();
        $this->assertNull($product->video_path);
        Storage::disk('public')->assertMissing($savedVideoPath);
    }
}
