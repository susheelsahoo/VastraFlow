<?php

namespace Tests\Feature\Seeders;

use App\Enums\ProductStatus;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogueSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_complete_demo_catalogue_for_both_stores(): void
    {
        Storage::fake('public');

        $this->seed([StoreSeeder::class, CatalogueSeeder::class]);

        $product = Product::query()
            ->with(['category', 'collections', 'images', 'variants.inventories'])
            ->where('slug', 'asmaira-velvet-embroidered-suit')
            ->firstOrFail();

        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseCount('product_collections', 4);
        $this->assertDatabaseCount('products', 8);
        $this->assertDatabaseCount('product_images', 8);
        $this->assertDatabaseCount('product_variants', 12);
        $this->assertDatabaseCount('inventories', 24);
        $this->assertDatabaseCount('stock_movements', 24);
        $this->assertSame(ProductStatus::Published, $product->status);
        $this->assertSame('Stitched Suits & Anarkalis', $product->category->name);
        $this->assertSame('GNB-AS-L-MR', $product->variants->first()->sku);
        $this->assertSame('8901000000002', $product->variants->first()->barcode);
        $this->assertSame(3, $product->collections->count());
        $this->assertSame(2, $product->variants->count());
        $this->assertSame(4, $product->variants->sum(fn ($variant): int => $variant->inventories->count()));
        Storage::disk('public')->assertExists('products/demo/gurniwaz-velvet-suit.svg');
    }

    public function test_rerunning_seeder_does_not_duplicate_records_or_overwrite_operational_stock(): void
    {
        Storage::fake('public');
        $this->seed([StoreSeeder::class, CatalogueSeeder::class]);
        $inventory = Inventory::query()->firstOrFail();
        $inventory->update(['quantity_on_hand' => 3, 'version' => 2]);

        $this->seed(CatalogueSeeder::class);

        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseCount('product_collections', 4);
        $this->assertDatabaseCount('products', 8);
        $this->assertDatabaseCount('product_variants', 12);
        $this->assertDatabaseCount('inventories', 24);
        $this->assertDatabaseCount('stock_movements', 24);
        $this->assertSame(3, $inventory->refresh()->quantity_on_hand);
        $this->assertSame(1, StockMovement::query()->where('inventory_id', $inventory->id)->count());
    }
}
