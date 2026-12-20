<?php

namespace Tests\Feature\Admin;

use App\Actions\Catalogue\ImportProductsFromSpreadsheet;
use App\Actions\Catalogue\ProductImportTemplate;
use App\Actions\Catalogue\SaveProduct;
use App\Enums\ProductClassification;
use App\Enums\ProductImportBatchStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductImage;
use App\Models\ProductImportBatch;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CatalogueManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_from_catalogue_to_staff_login(): void
    {
        $this->get(route('admin.catalogue.index'))
            ->assertRedirectToRoute('admin.login');
    }

    public function test_cashier_cannot_access_catalogue(): void
    {
        $cashier = User::factory()->create(['role' => UserRole::CashierStoreOne]);

        $this->actingAs($cashier)
            ->get(route('admin.catalogue.index'))
            ->assertForbidden();
    }

    public function test_inventory_manager_can_open_the_catalogue_entry_point(): void
    {
        $manager = User::factory()->inventoryManager()->create();

        $this->actingAs($manager)
            ->get('/admin/catalogue')
            ->assertOk()
            ->assertViewIs('admin.catalogue.products.index')
            ->assertSee('id="catalogueSidebarMenu" class="collapse show"', false)
            ->assertSee(route('admin.catalogue.index'), false)
            ->assertSee(route('admin.categories.index'), false)
            ->assertSee(route('admin.collections.index'), false);
    }

    public function test_inventory_manager_creates_a_category_and_collection_with_audit_records(): void
    {
        $manager = User::factory()->inventoryManager()->create();

        $categoryResponse = $this->actingAs($manager)->post(route('admin.categories.store'), [
            'name' => 'Festive Sarees',
            'slug' => '',
            'description' => 'Sarees for festive occasions.',
            'sort_order' => 10,
            'is_active' => '1',
        ]);

        $collectionResponse = $this->actingAs($manager)->post(route('admin.collections.store'), [
            'name' => 'New Arrivals',
            'slug' => '',
            'description' => 'Recently added products.',
            'sort_order' => 1,
            'is_active' => '1',
            'is_new_arrival' => '1',
        ]);

        $category = Category::query()->where('slug', 'festive-sarees')->firstOrFail();
        $collection = ProductCollection::query()->where('slug', 'new-arrivals')->firstOrFail();
        $categoryResponse->assertRedirectToRoute('admin.categories.edit', $category);
        $collectionResponse->assertRedirectToRoute('admin.collections.edit', $collection);

        $this->assertDatabaseHas('categories', [
            'name' => 'Festive Sarees',
            'slug' => 'festive-sarees',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('product_collections', [
            'name' => 'New Arrivals',
            'slug' => 'new-arrivals',
            'is_new_arrival' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'catalogue.category.created',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'catalogue.collection.created',
        ]);
    }

    public function test_inventory_manager_creates_a_draft_product_with_collection_and_image(): void
    {
        Storage::fake('public');
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create();
        $collection = ProductCollection::factory()->newArrivals()->create();
        [$storeOne, $storeTwo] = $this->createStores();

        $response = $this->actingAs($manager)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Emerald Silk Saree',
            'slug' => '',
            'description' => 'A rich emerald silk saree.',
            'price' => '3499.50',
            'original_price' => '3499.50',
            'classification' => ProductClassification::Unstitched->value,
            'status' => ProductStatus::Published->value,
            'collection_ids' => [$collection->id],
            'variants' => [[
                'sku' => 'GNB-EM-M-GR',
                'barcode' => '8902000000001',
                'size' => 'M',
                'colour' => 'Emerald',
                'quantities' => [
                    $storeOne->id => 12,
                    $storeTwo->id => 8,
                ],
            ]],
            'images' => [UploadedFile::fake()->image('emerald-saree.jpg', 800, 1000)],
            'image_alt_texts' => ['Emerald silk saree'],
        ]);

        $product = Product::query()->where('slug', 'emerald-silk-saree')->firstOrFail();
        $image = $product->images()->firstOrFail();
        $variant = $product->variants()->firstOrFail();

        $response->assertRedirectToRoute('admin.products.edit', $product);
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertNull($product->published_at);
        $this->assertDatabaseHas('product_collection_product', [
            'product_id' => $product->id,
            'product_collection_id' => $collection->id,
        ]);
        Storage::disk('public')->assertExists($image->path);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'sku' => 'GNB-EM-M-GR',
            'barcode' => '8902000000001',
            'size' => 'M',
            'colour' => 'Emerald',
        ]);
        $this->assertDatabaseHas('inventories', [
            'product_variant_id' => $variant->id,
            'store_id' => $storeOne->id,
            'quantity_on_hand' => 12,
        ]);
        $this->assertDatabaseHas('inventories', [
            'product_variant_id' => $variant->id,
            'store_id' => $storeTwo->id,
            'quantity_on_hand' => 8,
        ]);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'catalogue.product.created',
            'auditable_id' => $product->id,
        ]);
    }

    public function test_product_update_can_remove_an_image_and_return_product_to_draft(): void
    {
        Storage::fake('public');
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->published()->create();
        $image = ProductImage::factory()->for($product)->create(['path' => 'products/remove-me.jpg']);
        [$storeOne, $storeTwo] = $this->createStores();
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'M', 'colour' => 'Red']);
        Inventory::factory()->for($variant, 'variant')->for($storeOne)->create(['quantity_on_hand' => 5]);
        Inventory::factory()->for($variant, 'variant')->for($storeTwo)->create(['quantity_on_hand' => 3]);
        Storage::disk('public')->put($image->path, 'image data');

        $response = $this->actingAs($manager)->put(route('admin.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => $product->price,
            'original_price' => $product->original_price,
            'classification' => $product->classification->value,
            'status' => ProductStatus::Draft->value,
            'remove_image_ids' => [$image->id],
            'inventory_note' => 'Corrected after a physical stock count.',
            'variants' => [[
                'id' => $variant->id,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'size' => 'M',
                'colour' => 'Red',
                'quantities' => [
                    $storeOne->id => 7,
                    $storeTwo->id => 3,
                ],
            ]],
        ]);

        $response->assertRedirectToRoute('admin.products.edit', $product);
        $product->refresh();
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertNull($product->published_at);
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($image->path);
        $this->assertDatabaseHas('inventories', [
            'product_variant_id' => $variant->id,
            'store_id' => $storeOne->id,
            'quantity_on_hand' => 7,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $variant->id,
            'store_id' => $storeOne->id,
            'quantity_change' => 2,
            'reason_code' => 'catalogue_product_updated',
        ]);
    }

    public function test_existing_quantity_change_requires_an_adjustment_note(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->create();
        [$storeOne, $storeTwo] = $this->createStores();
        $variant = ProductVariant::factory()->for($product)->create(['size' => 'L', 'colour' => 'Blue']);
        Inventory::factory()->for($variant, 'variant')->for($storeOne)->create(['quantity_on_hand' => 4]);
        Inventory::factory()->for($variant, 'variant')->for($storeTwo)->create(['quantity_on_hand' => 2]);

        $response = $this->actingAs($manager)->put(route('admin.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => $product->price,
            'original_price' => $product->original_price,
            'classification' => $product->classification->value,
            'status' => $product->status->value,
            'variants' => [[
                'id' => $variant->id,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'size' => 'L',
                'colour' => 'Blue',
                'quantities' => [
                    $storeOne->id => 9,
                    $storeTwo->id => 2,
                ],
            ]],
        ]);

        $response->assertSessionHasErrors('inventory_note');
        $this->assertDatabaseHas('inventories', [
            'product_variant_id' => $variant->id,
            'store_id' => $storeOne->id,
            'quantity_on_hand' => 4,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_product_form_displays_variant_and_store_quantity_fields(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $this->createStores();

        $this->actingAs($manager)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Sizes, colours, and store stock')
            ->assertSee('SKU')
            ->assertSee('Barcode value')
            ->assertSee('Store 1 quantity')
            ->assertSee('Store 2 quantity')
            ->assertSee('Available colours')
            ->assertSee('Available sizes')
            ->assertSee('Generate')
            ->assertSee('Add one variant');
    }

    public function test_duplicate_variant_sku_and_barcode_are_rejected(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create();
        $existingVariant = ProductVariant::factory()->create([
            'sku' => 'GNB-DP-M-BL',
            'barcode' => '8902999999999',
        ]);
        [$storeOne, $storeTwo] = $this->createStores();

        $response = $this->actingAs($manager)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Duplicate Identity Product',
            'slug' => '',
            'description' => 'A product with duplicate identifiers.',
            'price' => '1999.00',
            'original_price' => '1999.00',
            'classification' => ProductClassification::Stitched->value,
            'status' => ProductStatus::Draft->value,
            'variants' => [[
                'sku' => mb_strtolower($existingVariant->sku),
                'barcode' => $existingVariant->barcode,
                'size' => 'M',
                'colour' => 'Blue',
                'quantities' => [
                    $storeOne->id => 2,
                    $storeTwo->id => 2,
                ],
            ]],
        ]);

        $response->assertSessionHasErrors([
            'variants.0.sku' => 'This SKU is already assigned to another variant.',
            'variants.0.barcode' => 'This barcode is already assigned to another variant.',
        ]);
        $this->assertDatabaseMissing('products', ['slug' => 'duplicate-identity-product']);
    }

    #[DataProvider('variantSearchTerms')]
    public function test_catalogue_can_be_searched_by_variant_identity(string $searchTerm): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->create(['name' => 'Searchable Velvet Suit']);
        ProductVariant::factory()->for($product)->create([
            'sku' => 'GNB-SR-M-BK',
            'barcode' => '8902888888888',
        ]);
        Product::factory()->create(['name' => 'Unrelated Product']);

        $this->actingAs($manager)->get(route('admin.catalogue.index', ['search' => $searchTerm]))
            ->assertOk()
            ->assertSee('Searchable Velvet Suit')
            ->assertDontSee('Unrelated Product');
    }

    /** @return array<string, array{string}> */
    public static function variantSearchTerms(): array
    {
        return [
            'SKU' => ['GNB-SR-M-BK'],
            'barcode' => ['8902888888888'],
        ];
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();

        $response = $this->actingAs($manager)
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirectToRoute('admin.categories.index');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_category_with_a_soft_deleted_product_cannot_be_deleted(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create();
        Product::factory()->for($category)->create()->delete();

        $response = $this->actingAs($manager)
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirectToRoute('admin.categories.index')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_inventory_manager_can_remove_a_pending_review_product_and_keep_its_history(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $batch = ProductImportBatch::factory()->create(['created_by' => $manager->id]);
        $product = Product::factory()->create([
            'name' => 'Removable Pending Suit',
            'status' => ProductStatus::PendingReview,
            'product_import_batch_id' => $batch->id,
        ]);
        $variant = ProductVariant::factory()->for($product)->create();
        $inventory = Inventory::factory()->for($variant, 'variant')->create([
            'quantity_on_hand' => 0,
            'quantity_reserved' => 0,
        ]);

        $response = $this->actingAs($manager)
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirectToRoute('admin.catalogue.index')
            ->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
        $this->assertDatabaseHas('inventories', ['id' => $inventory->id]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'catalogue.product_import.product_removed',
            'auditable_id' => $product->id,
        ]);
        $this->assertTrue($variant->fresh()->product->trashed());

        $this->actingAs($manager)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertDontSee('Removable Pending Suit');

        $this->actingAs($manager)
            ->from(route('admin.inventory.index'))
            ->post(route('admin.inventory.adjustments.store', $inventory), [
                'adjustment_type' => 'correction',
                'direction' => 'add',
                'quantity' => 1,
                'reason_code' => 'stock_count',
                'note' => 'Attempt to adjust a deleted product.',
            ])
            ->assertRedirectToRoute('admin.inventory.index')
            ->assertSessionHasErrors('inventory');

        $this->assertDatabaseHas('inventories', ['id' => $inventory->id, 'quantity_on_hand' => 0]);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->actingAs($manager)
            ->from(route('admin.inventory.index'))
            ->put(route('admin.inventory.threshold.update', $inventory), ['reorder_level' => 8])
            ->assertRedirectToRoute('admin.inventory.index')
            ->assertSessionHasErrors('inventory');

        $this->assertDatabaseHas('inventories', ['id' => $inventory->id, 'reorder_level' => 5]);
    }

    public function test_pending_review_product_with_stock_cannot_be_deleted(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $batch = ProductImportBatch::factory()->create(['created_by' => $manager->id]);
        $product = Product::factory()->create([
            'name' => 'Pending Suit With Stock',
            'status' => ProductStatus::PendingReview,
            'product_import_batch_id' => $batch->id,
        ]);
        $variant = ProductVariant::factory()->for($product)->create();
        Inventory::factory()->for($variant, 'variant')->create([
            'quantity_on_hand' => 4,
            'quantity_reserved' => 1,
        ]);

        $response = $this->actingAs($manager)
            ->from(route('admin.catalogue.index'))
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirectToRoute('admin.catalogue.index')
            ->assertSessionHas('error', 'This product cannot be removed while stock is on hand or reserved.');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_published_product_cannot_be_deleted(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->published()->create();

        $this->actingAs($manager)
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_draft_product_cannot_be_deleted(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->create(['status' => ProductStatus::Draft]);

        $this->actingAs($manager)
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_cashier_cannot_delete_a_pending_review_product(): void
    {
        $cashier = User::factory()->cashierAt(Store::factory()->create())->create();
        $batch = ProductImportBatch::factory()->create();
        $product = Product::factory()->create([
            'status' => ProductStatus::PendingReview,
            'product_import_batch_id' => $batch->id,
        ]);

        $this->actingAs($cashier)
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_inventory_manager_can_review_and_approve_an_imported_product_to_draft_with_stock(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create(['name' => 'Test Clothing']);
        [$storeOne, $storeTwo] = $this->createStores();
        $workbook = $this->validProductImportWorkbook($category->name);

        $uploadResponse = $this->actingAs($manager)
            ->post(route('admin.products.import'), ['file' => $workbook]);
        $batch = ProductImportBatch::query()->firstOrFail();

        $uploadResponse->assertRedirectToRoute('admin.products.import-batches.show', $batch);
        $this->assertSame(ProductImportBatchStatus::PendingReview, $batch->status);
        $this->assertSame(1, $batch->product_count);
        $this->assertSame(2, $batch->variant_count);
        $product = Product::query()->where('name', 'Review Sample Dress')->firstOrFail();
        $this->assertSame(ProductStatus::PendingReview, $product->status);
        $this->assertSame($batch->id, $product->product_import_batch_id);
        $this->assertDatabaseCount('inventories', 4);
        $this->assertDatabaseHas('inventories', ['quantity_on_hand' => 0, 'quantity_reserved' => 0]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'catalogue.product_import.staged',
            'auditable_id' => $batch->id,
        ]);
        $this->get(route('admin.products.import-batches.show', $batch))
            ->assertOk()
            ->assertViewHas('reconciliation', fn (array $reconciliation): bool => $reconciliation['status'] === 'Awaiting approval'
                && $reconciliation['expected_products'] === 1
                && $reconciliation['actual_products'] === 1
                && $reconciliation['pending_products'] === 1
                && $reconciliation['stores'][0]['expected_approved'] === 0
                && $reconciliation['stores'][0]['recorded'] === 0
            )
            ->assertSee('Approve & record opening stock')
            ->assertSee('Import reconciliation')
            ->assertSee('Awaiting approval')
            ->assertSee('View product')
            ->assertSee(route('admin.products.preview', $product), false)
            ->assertSee('Review Sample Dress');

        $this->get(route('admin.products.preview', $product))
            ->assertOk()
            ->assertViewIs('storefront.product-preview')
            ->assertSee('Review Sample Dress');

        $this->post(route('admin.products.import-batches.products.approve', [$batch, $product]))
            ->assertRedirectToRoute('admin.products.import-batches.show', $batch)
            ->assertSessionHas('success');

        $batch->refresh();
        $this->assertSame(ProductImportBatchStatus::Completed, $batch->status);
        $this->assertNotNull($batch->committed_at);
        $product->refresh();
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertDatabaseHas('products', [
            'name' => 'Review Sample Dress',
            'status' => ProductStatus::Draft->value,
        ]);
        $this->assertDatabaseCount('product_variants', 2);
        $this->assertDatabaseHas('inventories', [
            'store_id' => $storeOne->id,
            'quantity_on_hand' => 2,
        ]);
        $this->assertDatabaseHas('inventories', [
            'store_id' => $storeTwo->id,
            'quantity_on_hand' => 1,
        ]);
        $this->assertDatabaseCount('stock_movements', 3);
        $this->assertSame(3, $batch->stockMovements()->count());
        $this->assertDatabaseMissing('stock_movements', ['product_import_batch_id' => null]);
        $this->get(route('admin.products.import-batches.show', $batch))
            ->assertOk()
            ->assertViewHas('reconciliation', fn (array $reconciliation): bool => $reconciliation['status'] === 'Reconciled'
                && $reconciliation['is_balanced']
                && $reconciliation['pending_products'] === 0
                && $reconciliation['stores'][0]['expected_approved'] === 3
                && $reconciliation['stores'][0]['recorded'] === 3
                && $reconciliation['stores'][0]['variance'] === 0
                && $reconciliation['stores'][1]['expected_approved'] === 1
                && $reconciliation['stores'][1]['recorded'] === 1
                && $reconciliation['stores'][1]['variance'] === 0
            );
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'catalogue.product_import.product_approved',
            'auditable_id' => $product->id,
        ]);
    }

    public function test_malformed_workbook_is_rejected_without_creating_import_records(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $malformedWorkbook = UploadedFile::fake()->createWithContent('broken.xlsx', 'This is not an Excel workbook.');

        $this->actingAs($manager)
            ->from(route('admin.products.import-form'))
            ->post(route('admin.products.import'), ['file' => $malformedWorkbook])
            ->assertRedirect(route('admin.products.import-form'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('product_import_batches', 0);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_variants', 0);
        $this->assertDatabaseCount('inventories', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_import_rolls_back_all_records_after_a_simulated_partial_failure(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create(['name' => 'Test Clothing']);
        $this->createStores();
        $realSaveProduct = app(SaveProduct::class);
        $saveProduct = \Mockery::mock(SaveProduct::class);
        $calls = 0;
        $saveProduct->shouldReceive('handle')
            ->twice()
            ->andReturnUsing(function (array $attributes, User $actor, Request $request) use (&$calls, $realSaveProduct): Product {
                $calls++;
                if ($calls === 2) {
                    throw new RuntimeException('Simulated failure after the first product was saved.');
                }

                return $realSaveProduct->handle($attributes, $actor, $request);
            });
        $this->instance(SaveProduct::class, $saveProduct);
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($manager)->post(route('admin.products.import'), [
                'file' => $this->validProductImportWorkbook($category->name, 2),
            ]);
            $this->fail('The simulated second-product failure should be rethrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated failure after the first product was saved.', $exception->getMessage());
        }

        $this->assertDatabaseCount('product_import_batches', 0);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_variants', 0);
        $this->assertDatabaseCount('inventories', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_inventory_manager_can_discard_pending_products_without_removing_approved_drafts(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create(['name' => 'Test Clothing']);
        $this->createStores();

        $this->actingAs($manager)
            ->post(route('admin.products.import'), [
                'file' => $this->validProductImportWorkbook($category->name),
            ])
            ->assertSessionHasNoErrors();
        $batch = ProductImportBatch::query()->firstOrFail();
        $product = Product::query()->where('name', 'Review Sample Dress')->firstOrFail();

        $this->delete(route('admin.products.import-batches.discard', $batch))
            ->assertRedirectToRoute('admin.products.import-batches.show', $batch)
            ->assertSessionHas('success');

        $batch->refresh();
        $this->assertSame(ProductImportBatchStatus::Discarded, $batch->status);
        $this->assertNotNull($batch->discarded_at);
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseCount('product_variants', 2);
        $this->assertDatabaseCount('inventories', 4);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'catalogue.product_import.product_removed',
            'auditable_id' => $product->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'catalogue.product_import.pending_products_discarded',
            'auditable_id' => $batch->id,
        ]);
    }

    public function test_import_can_approve_some_products_and_leave_the_rest_pending_review(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create(['name' => 'Test Clothing']);
        [$storeOne, $storeTwo] = $this->createStores();

        $this->actingAs($manager)
            ->post(route('admin.products.import'), [
                'file' => $this->validProductImportWorkbook($category->name, 2),
            ])
            ->assertSessionHasNoErrors();
        $batch = ProductImportBatch::query()->firstOrFail();
        $firstProduct = Product::query()->where('name', 'Review Sample Dress')->firstOrFail();
        $secondProduct = Product::query()->where('name', 'Review Sample Skirt')->firstOrFail();
        $firstVariant = $firstProduct->variants()->where('size', 'M')->where('colour', 'Blue')->firstOrFail();
        $secondVariant = $secondProduct->variants()->where('size', 'M')->where('colour', 'Green')->firstOrFail();
        $this->assertMatchesRegularExpression('/^GUR-M-BLUE-\d{4}$/', $firstVariant->sku);
        $this->assertMatchesRegularExpression('/^GUR-M-GREEN-\d{4}$/', $secondVariant->sku);
        $this->assertDatabaseCount('stock_movements', 0);

        $pendingInventory = $firstVariant->inventories()->where('store_id', $storeOne->id)->firstOrFail();
        $this->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertDontSee('Review Sample Dress');
        $this->from(route('admin.inventory.index'))
            ->post(route('admin.inventory.adjustments.store', $pendingInventory), [
                'adjustment_type' => 'correction',
                'direction' => 'add',
                'quantity' => 1,
                'reason_code' => 'stock_count',
                'note' => 'Attempt to adjust a pending import product.',
            ])
            ->assertRedirectToRoute('admin.inventory.index')
            ->assertSessionHasErrors('inventory');
        $this->assertDatabaseHas('inventories', [
            'id' => $pendingInventory->id,
            'quantity_on_hand' => 0,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->post(route('admin.products.import-batches.products.approve', [$batch, $firstProduct]))
            ->assertRedirectToRoute('admin.products.import-batches.show', $batch)
            ->assertSessionHas('success');

        $this->assertSame(ProductStatus::Draft, $firstProduct->fresh()->status);
        $this->assertSame(ProductStatus::PendingReview, $secondProduct->fresh()->status);
        $this->assertSame(ProductImportBatchStatus::PartiallyApproved, $batch->fresh()->status);
        $this->assertDatabaseHas('inventories', [
            'product_variant_id' => $firstVariant->id,
            'store_id' => $storeOne->id,
            'quantity_on_hand' => 2,
        ]);
        $this->assertDatabaseHas('inventories', [
            'product_variant_id' => $secondVariant->id,
            'store_id' => $storeOne->id,
            'quantity_on_hand' => 0,
        ]);
        $this->assertDatabaseCount('stock_movements', 3);

        $this->get(route('admin.catalogue.index', ['status' => ProductStatus::PendingReview->value]))
            ->assertOk()
            ->assertSee('Review Sample Skirt')
            ->assertDontSee('Review Sample Dress');
        $this->get(route('admin.catalogue.index', ['status' => ProductStatus::Draft->value]))
            ->assertOk()
            ->assertSee('Review Sample Dress')
            ->assertDontSee('Review Sample Skirt');
    }

    public function test_earlier_staged_import_can_be_prepared_for_product_by_product_review(): void
    {
        Storage::fake('local');
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create(['name' => 'Test Clothing']);
        $this->createStores();
        $file = $this->validProductImportWorkbook($category->name);
        $filePath = $file->storeAs('product-imports', 'legacy-review.xlsx', 'local');
        $preview = app(ImportProductsFromSpreadsheet::class)->preview($file);
        foreach ($preview['items'] as &$item) {
            unset($item['product_code']);
        }
        unset($item);
        $batch = ProductImportBatch::factory()->create([
            'created_by' => $manager->id,
            'file_path' => $filePath,
            'preview_data' => $preview,
        ]);

        $this->actingAs($manager)
            ->get(route('admin.products.import-batches.show', $batch))
            ->assertOk()
            ->assertSee('Prepare for product review')
            ->assertSee('Needs preparation');

        $this->post(route('admin.products.import-batches.prepare', $batch))
            ->assertRedirectToRoute('admin.products.import-batches.show', $batch)
            ->assertSessionHas('success');

        $batch->refresh();
        $product = Product::query()->where('name', 'Review Sample Dress')->firstOrFail();
        $this->assertSame(ProductImportBatchStatus::PendingReview, $batch->status);
        $this->assertNull($batch->file_path);
        $this->assertSame($product->id, $batch->preview_data['items'][0]['product_id']);
        $this->assertSame(ProductStatus::PendingReview, $product->status);
        Storage::disk('local')->assertMissing('product-imports/legacy-review.xlsx');
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cashier_cannot_view_or_stage_product_import_batches(): void
    {
        $cashier = User::factory()->cashierAt(Store::factory()->create())->create();

        $this->actingAs($cashier)
            ->get(route('admin.products.import-form'))
            ->assertForbidden();

        $this->post(route('admin.products.import'), ['file' => UploadedFile::fake()->create('products.xlsx')])
            ->assertForbidden();

        $this->assertDatabaseCount('product_import_batches', 0);
    }

    public function test_catalogue_output_escapes_product_names(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        Product::factory()->create(['name' => "Saree <script>alert('xss')</script>"]);

        $response = $this->actingAs($manager)->get(route('admin.catalogue.index'));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
    }

    public function test_category_edit_and_index_expose_products_for_updating(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create(['name' => 'Bridal Velvet']);
        $product = Product::factory()->for($category)->create([
            'name' => 'Sarika Velvet Suit',
            'description' => 'Hand-embroidered festive velvet ensemble.',
            'price' => 6490.00,
        ]);

        $this->actingAs($manager)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee(route('admin.catalogue.index', ['category_id' => $category->id]), false)
            ->assertSee('View products');

        $this->actingAs($manager)
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('Products in Bridal Velvet')
            ->assertSee('Sarika Velvet Suit')
            ->assertSee('Hand-embroidered festive velvet ensemble.')
            ->assertSee(route('admin.products.edit', $product), false)
            ->assertSee(route('admin.products.preview', $product), false);
    }

    /** @return array{Store, Store} */
    private function createStores(): array
    {
        return [
            Store::factory()->create(['code' => Store::STORE_ONE_CODE, 'name' => 'Store 1']),
            Store::factory()->create(['code' => Store::STORE_TWO_CODE, 'name' => 'Store 2']),
        ];
    }

    private function validProductImportWorkbook(string $categoryName, int $productCount = 1): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Products');
        $sheet->fromArray(ProductImportTemplate::HEADERS, null, 'A1');
        $rows = [
            ['REVIEW-SAMPLE', 'Review Sample Dress', 'A test product.', $categoryName, '', 'stitched', 2000, 1500, 'M', 'Blue', 2, 1],
            ['REVIEW-SAMPLE', 'Review Sample Dress', 'A test product.', $categoryName, '', 'stitched', 2000, 1500, 'L', 'Blue', 1, 0],
        ];
        if ($productCount === 2) {
            $rows[] = ['REVIEW-SKIRT', 'Review Sample Skirt', 'A second test product.', $categoryName, '', 'stitched', 1800, 1400, 'M', 'Green', 3, 2];
        }
        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $cell = Coordinate::stringFromColumnIndex($columnIndex + 1).($rowIndex + 2);
                $type = in_array($columnIndex, [6, 7, 10, 11], true)
                    ? DataType::TYPE_NUMERIC
                    : DataType::TYPE_STRING;
                $sheet->setCellValueExplicit($cell, $value, $type);
            }
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'product-import-');
        (new Xlsx($spreadsheet))->save($temporaryPath);
        $spreadsheet->disconnectWorksheets();
        $contents = file_get_contents($temporaryPath);
        unlink($temporaryPath);

        return UploadedFile::fake()->createWithContent('sample-products.xlsx', $contents);
    }
}
