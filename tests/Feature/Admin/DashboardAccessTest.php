<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_administrator_login(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirectToRoute('admin.login');
    }

    public function test_inventory_manager_can_view_dashboard_without_user_management_navigation(): void
    {
        $inventoryManager = User::factory()->inventoryManager()->create();

        $response = $this->actingAs($inventoryManager)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Staff Users');
        $response->assertDontSee('Recent audit activity');
    }

    public function test_administrator_can_view_dashboard(): void
    {
        $administrator = User::factory()->admin()->create();

        $response = $this->actingAs($administrator)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewIs('admin.dashboard');
        $response->assertSee('aria-label="Primary header"', false);
        $response->assertSee('aria-label="Admin navigation"', false);
        $response->assertSee('aria-label="Main content"', false);
        $response->assertSee('Staff Access');
        $response->assertSee($administrator->name);
    }

    public function test_dashboard_escapes_administrator_name(): void
    {
        $administrator = User::factory()->admin()->create([
            'name' => "Administrator <script>alert('xss')</script>",
        ]);

        $response = $this->actingAs($administrator)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
    }

    public function test_administrator_dashboard_displays_live_catalogue_inventory_and_customer_data(): void
    {
        $administrator = User::factory()->admin()->create();
        $storeOne = Store::factory()->create([
            'code' => Store::STORE_ONE_CODE,
            'name' => 'Patiala Store',
        ]);
        Store::factory()->create([
            'code' => Store::STORE_TWO_CODE,
            'name' => 'Mohali Store',
        ]);
        $category = Category::factory()->create(['name' => 'Festive Wear']);
        $publishedProduct = Product::factory()->published()->for($category)->create([
            'name' => 'Noor Embroidered Suit',
        ]);
        Product::factory()->for($category)->create();
        $variant = ProductVariant::factory()->for($publishedProduct)->create([
            'sku' => 'GNB-NR-M-MR',
            'colour' => 'Maroon',
            'size' => 'M',
        ]);
        $inventory = Inventory::factory()->for($variant, 'variant')->for($storeOne)->create([
            'quantity_on_hand' => 7,
            'quantity_reserved' => 3,
            'reorder_level' => 5,
        ]);
        StockMovement::factory()->for($inventory)->create([
            'product_variant_id' => $variant->id,
            'store_id' => $storeOne->id,
            'actor_id' => $administrator->id,
            'quantity_before' => 3,
            'quantity_change' => 4,
            'quantity_after' => 7,
        ]);
        Customer::factory()->create();
        AuditLog::record('catalogue.product.created', $administrator, $publishedProduct);

        $response = $this->actingAs($administrator)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('catalogueSummary', fn (array $summary): bool => $summary === [
            'products' => 2,
            'published' => 1,
            'variants' => 1,
            'categories' => 1,
        ]);
        $response->assertViewHas('customerCount', 1);
        $response->assertViewHas('inventorySummary', fn ($summary): bool => (int) $summary->on_hand === 7
            && (int) $summary->reserved === 3
            && (int) $summary->available === 4
            && (int) $summary->low_stock === 1);
        $response->assertSee('Noor Embroidered Suit');
        $response->assertSee('GNB-NR-M-MR');
        $response->assertSee('Patiala Store');
        $response->assertSee('Recent audit activity');
    }
}
