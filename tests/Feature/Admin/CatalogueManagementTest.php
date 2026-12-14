<?php

namespace Tests\Feature\Admin;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_inventory_manager_can_delete_a_draft_product_without_stock_and_keep_its_history(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->create(['name' => 'Removable Draft Suit']);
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
            'event' => 'catalogue.product.deleted',
            'auditable_id' => $product->id,
        ]);
        $this->assertTrue($variant->fresh()->product->trashed());

        $this->actingAs($manager)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertDontSee('Removable Draft Suit');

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

    public function test_draft_product_with_stock_cannot_be_deleted(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->create(['name' => 'Draft Suit With Stock']);
        $variant = ProductVariant::factory()->for($product)->create();
        Inventory::factory()->for($variant, 'variant')->create([
            'quantity_on_hand' => 4,
            'quantity_reserved' => 1,
        ]);

        $response = $this->actingAs($manager)
            ->from(route('admin.catalogue.index'))
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirectToRoute('admin.catalogue.index')
            ->assertSessionHas('error', 'This Draft product cannot be deleted while any stock is on hand or reserved. Set its store quantities to zero first.');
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

    public function test_cashier_cannot_delete_a_draft_product(): void
    {
        $cashier = User::factory()->cashierAt(Store::factory()->create())->create();
        $product = Product::factory()->create();

        $this->actingAs($cashier)
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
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
}
