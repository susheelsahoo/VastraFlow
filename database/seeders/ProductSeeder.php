<?php

namespace Database\Seeders;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stores = Store::query()
            ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
            ->get()
            ->keyBy('code');

        if ($stores->count() !== 2) {
            throw new RuntimeException('Run FoundationSeeder before ProductSeeder.');
        }

        $products = $this->products();
        $categorySlugs = collect($products)->pluck('category')->unique();

        $categories = Category::query()
            ->whereIn('slug', $categorySlugs)
            ->get()
            ->keyBy('slug');

        $missingCategories = $categorySlugs->diff($categories->keys());

        if ($missingCategories->isNotEmpty()) {
            throw new RuntimeException('Run CategorySeeder before ProductSeeder.');
        }

        $collectionSlugs = collect($products)
            ->pluck('collections')
            ->flatten()
            ->unique();

        $collections = ProductCollection::query()
            ->whereIn('slug', $collectionSlugs)
            ->get()
            ->keyBy('slug');

        $missingCollections = $collectionSlugs->diff($collections->keys());

        if ($missingCollections->isNotEmpty()) {
            throw new RuntimeException('Run ProductCollectionSeeder before ProductSeeder.');
        }

        $this->copyProductImages($products);

        DB::transaction(function () use ($categories, $collections, $products, $stores): void {
            foreach ($products as $productData) {
                $product = Product::query()->updateOrCreate(
                    ['slug' => $productData['slug']],
                    [
                        'category_id' => $categories[$productData['category']]->id,
                        'name' => $productData['name'],
                        'description' => $productData['description'],
                        'price' => $productData['price'],
                        'original_price' => $productData['original_price'],
                        'currency' => 'INR',
                        'classification' => $productData['classification'],
                        'status' => ProductStatus::Published,
                        'published_at' => now(),
                    ],
                );

                $product->collections()->sync(
                    collect($productData['collections'])
                        ->map(fn (string $slug): int => $collections[$slug]->id)
                        ->all(),
                );

                $product->images()->updateOrCreate(
                    ['path' => $productData['image']],
                    ['alt_text' => $productData['name'], 'sort_order' => 0],
                );

                foreach ($productData['variants'] as $variantData) {
                    $variant = ProductVariant::query()->updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'size' => $variantData['size'],
                            'colour' => $variantData['colour'],
                        ],
                        [
                            'sku' => $variantData['sku'],
                            'barcode' => $variantData['barcode'],
                            'is_active' => true,
                        ],
                    );

                    foreach ($variantData['quantities'] as $storeCode => $quantity) {
                        $this->seedOpeningInventory(
                            variant: $variant,
                            store: $stores[$storeCode],
                            quantity: $quantity,
                        );
                    }
                }
            }
        });
    }

    /** @param list<array<string, mixed>> $products */
    private function copyProductImages(array $products): void
    {
        foreach ($products as $product) {
            $source = public_path('storefront/assets/images/'.basename($product['image']));

            if (! File::isFile($source)) {
                throw new RuntimeException("Seed image not found: {$source}");
            }

            Storage::disk('public')->put($product['image'], File::get($source));
        }
    }

    private function seedOpeningInventory(ProductVariant $variant, Store $store, int $quantity): void
    {
        $inventory = Inventory::query()->firstOrCreate(
            ['product_variant_id' => $variant->id, 'store_id' => $store->id],
            [
                'quantity_on_hand' => $quantity,
                'quantity_reserved' => 0,
                'reorder_level' => 5,
                'version' => 1,
            ],
        );

        if (! $inventory->wasRecentlyCreated) {
            return;
        }

        StockMovement::query()->create([
            'inventory_id' => $inventory->id,
            'product_variant_id' => $variant->id,
            'store_id' => $store->id,
            'actor_id' => null,
            'movement_type' => StockMovementType::OpeningStock,
            'quantity_change' => $quantity,
            'quantity_before' => 0,
            'quantity_after' => $quantity,
            'reason_code' => 'catalogue_demo_seeded',
            'note' => 'Opening inventory created by ProductSeeder.',
            'occurred_at' => now(),
        ]);
    }

    /**
     * @return list<array{
     *     slug: string,
     *     name: string,
     *     description: string,
     *     price: string,
     *     original_price: string,
     *     classification: ProductClassification,
     *     category: string,
     *     collections: list<string>,
     *     image: string,
     *     variants: list<array{
     *         sku: string,
     *         barcode: string,
     *         size: string,
     *         colour: string,
     *         quantities: array<string, int>
     *     }>
     * }>
     */
    private function products(): array
    {
        return [
            [
                'slug' => 'asmaira-velvet-embroidered-suit',
                'name' => 'Asmaira Velvet Embroidered Suit',
                'description' => 'A rich maroon velvet suit finished with intricate zari embroidery for winter celebrations.',
                'price' => '8990.00',
                'original_price' => '8990.00',
                'classification' => ProductClassification::Stitched,
                'category' => 'heavy-party-wear-suits',
                'collections' => ['punjabi-suits', 'party-wear-collection', 'wedding-collection'],
                'image' => 'products/demo/gurniwaz-velvet-suit.svg',
                'variants' => [
                    ['sku' => 'GNB-AS-M-MR', 'barcode' => '8901000000001', 'size' => 'M', 'colour' => 'Maroon', 'quantities' => ['store-1' => 12, 'store-2' => 8]],
                    ['sku' => 'GNB-AS-L-MR', 'barcode' => '8901000000002', 'size' => 'L', 'colour' => 'Maroon', 'quantities' => ['store-1' => 9, 'store-2' => 6]],
                ],
            ],
            [
                'slug' => 'zariya-organza-embroidered-suit',
                'name' => 'Zariya Organza Embroidered Suit',
                'description' => 'An ivory unstitched organza ensemble with delicate threadwork and festive detailing.',
                'price' => '6490.00',
                'original_price' => '6490.00',
                'classification' => ProductClassification::Unstitched,
                'category' => 'unstitched-suits',
                'collections' => ['punjabi-suits', 'wedding-collection', 'new-arrivals'],
                'image' => 'products/demo/gurniwaz-organza-suit.svg',
                'variants' => [
                    ['sku' => 'GNB-ZR-US-IV', 'barcode' => '8901000000003', 'size' => 'Unstitched', 'colour' => 'Ivory', 'quantities' => ['store-1' => 14, 'store-2' => 10]],
                ],
            ],
            [
                'slug' => 'meher-embroidered-anarkali-set',
                'name' => 'Meher Embroidered Anarkali Set',
                'description' => 'A flowing rose Anarkali set with tonal embroidery and a coordinated dupatta.',
                'price' => '7490.00',
                'original_price' => '7490.00',
                'classification' => ProductClassification::Stitched,
                'category' => 'anarkali-suits',
                'collections' => ['punjabi-suits', 'party-wear-collection', 'wedding-collection', 'new-arrivals'],
                'image' => 'products/demo/gurniwaz-anarkali.svg',
                'variants' => [
                    ['sku' => 'GNB-MH-S-RS', 'barcode' => '8901000000004', 'size' => 'S', 'colour' => 'Rose', 'quantities' => ['store-1' => 8, 'store-2' => 7]],
                    ['sku' => 'GNB-MH-M-RS', 'barcode' => '8901000000005', 'size' => 'M', 'colour' => 'Rose', 'quantities' => ['store-1' => 11, 'store-2' => 9]],
                ],
            ],
            [
                'slug' => 'rumi-knitted-winter-suit',
                'name' => 'Rumi Knitted Winter Suit',
                'description' => 'An unstitched charcoal winter suit with a soft knitted texture and understated motifs.',
                'price' => '4290.00',
                'original_price' => '4290.00',
                'classification' => ProductClassification::Unstitched,
                'category' => 'unstitched-suits',
                'collections' => ['punjabi-suits'],
                'image' => 'products/demo/gurniwaz-knitted-suit.svg',
                'variants' => [
                    ['sku' => 'GNB-RM-US-CH', 'barcode' => '8901000000006', 'size' => 'Unstitched', 'colour' => 'Charcoal', 'quantities' => ['store-1' => 16, 'store-2' => 12]],
                ],
            ],
            [
                'slug' => 'nazaakat-velvet-evening-dress',
                'name' => 'Nazaakat Velvet Evening Dress',
                'description' => 'A wine velvet evening dress with an elegant fall and fine hand-finished accents.',
                'price' => '7790.00',
                'original_price' => '7790.00',
                'classification' => ProductClassification::Stitched,
                'category' => 'gowns',
                'collections' => ['party-wear-collection', 'wedding-collection'],
                'image' => 'products/demo/gurniwaz-velvet-dress.svg',
                'variants' => [
                    ['sku' => 'GNB-NZ-M-WN', 'barcode' => '8901000000007', 'size' => 'M', 'colour' => 'Wine', 'quantities' => ['store-1' => 7, 'store-2' => 5]],
                    ['sku' => 'GNB-NZ-L-WN', 'barcode' => '8901000000008', 'size' => 'L', 'colour' => 'Wine', 'quantities' => ['store-1' => 6, 'store-2' => 4]],
                ],
            ],
            [
                'slug' => 'aafreen-kaftan-coord-set',
                'name' => 'Aafreen Kaftan Co-ord Set',
                'description' => 'A fluid teal kaftan co-ord designed for effortless festive and occasion dressing.',
                'price' => '5990.00',
                'original_price' => '5990.00',
                'classification' => ProductClassification::Stitched,
                'category' => 'co-ord-sets',
                'collections' => ['womens-collection', 'new-arrivals'],
                'image' => 'products/demo/gurniwaz-kaftan-coord.svg',
                'variants' => [
                    ['sku' => 'GNB-AF-FS-TL', 'barcode' => '8901000000009', 'size' => 'Free Size', 'colour' => 'Teal', 'quantities' => ['store-1' => 10, 'store-2' => 8]],
                ],
            ],
            [
                'slug' => 'rooh-cotton-printed-suit',
                'name' => 'Rooh Cotton Printed Suit',
                'description' => 'A breathable indigo cotton suit material with an artisanal all-over print.',
                'price' => '3290.00',
                'original_price' => '3290.00',
                'classification' => ProductClassification::Unstitched,
                'category' => 'printed-cotton-suits',
                'collections' => ['punjabi-suits', 'cotton-suits', 'new-arrivals'],
                'image' => 'products/demo/gurniwaz-cotton-suit.svg',
                'variants' => [
                    ['sku' => 'GNB-RH-US-IN', 'barcode' => '8901000000010', 'size' => 'Unstitched', 'colour' => 'Indigo', 'quantities' => ['store-1' => 20, 'store-2' => 15]],
                ],
            ],
            [
                'slug' => 'noorani-phiran-potli-set',
                'name' => 'Noorani Phiran & Potli Set',
                'description' => 'An emerald Pakistani-inspired phiran paired with a coordinated embroidered potli.',
                'price' => '7490.00',
                'original_price' => '8490.00',
                'classification' => ProductClassification::Stitched,
                'category' => 'festive-wear',
                'collections' => ['party-wear-collection', 'wedding-collection'],
                'image' => 'products/demo/gurniwaz-phiran-potli.svg',
                'variants' => [
                    ['sku' => 'GNB-NR-M-EM', 'barcode' => '8901000000011', 'size' => 'M', 'colour' => 'Emerald', 'quantities' => ['store-1' => 9, 'store-2' => 7]],
                    ['sku' => 'GNB-NR-L-EM', 'barcode' => '8901000000012', 'size' => 'L', 'colour' => 'Emerald', 'quantities' => ['store-1' => 7, 'store-2' => 5]],
                ],
            ],
        ];
    }
}
