<?php

namespace Tests\Feature\Admin;

use App\Enums\InventoryAdjustmentType;
use App\Enums\StockAdjustmentDirection;
use App\Enums\StockAdjustmentReason;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use LogicException;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_staff_login(): void
    {
        $this->get(route('admin.inventory.index'))
            ->assertRedirectToRoute('admin.login');
    }

    public function test_cashier_cannot_access_inventory(): void
    {
        $store = Store::factory()->create(['code' => Store::STORE_ONE_CODE]);
        $cashier = User::factory()->cashierAt($store, UserRole::CashierStoreOne)->create();

        $this->actingAs($cashier)
            ->get(route('admin.inventory.index'))
            ->assertForbidden();
    }

    public function test_inventory_manager_views_filtered_low_stock_with_escaped_product_name(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $lowStock = $this->createInventory([
            'product_name' => "Silk <script>alert('xss')</script>",
            'quantity_on_hand' => 4,
            'quantity_reserved' => 1,
            'reorder_level' => 3,
        ]);
        $this->createInventory([
            'quantity_on_hand' => 20,
            'quantity_reserved' => 0,
            'reorder_level' => 3,
        ]);

        $response = $this->actingAs($manager)->get(route('admin.inventory.index', [
            'store_id' => $lowStock->store_id,
            'stock_status' => 'low',
        ]));

        $response->assertOk();
        $response->assertViewIs('admin.inventory.index');
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
        $response->assertSee('Low stock');
    }

    public function test_inventory_can_be_searched_by_variant_sku(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $matchingInventory = $this->createInventory(['product_name' => 'Matching Silk Suit']);
        ProductVariant::query()->findOrFail($matchingInventory->product_variant_id)->update([
            'sku' => 'GNB-MATCH-M-RD',
        ]);
        $this->createInventory(['product_name' => 'Unrelated Cotton Suit']);

        $response = $this->actingAs($manager)->get(route('admin.inventory.index', [
            'search' => 'GNB-MATCH-M-RD',
        ]));

        $response->assertOk();
        $response->assertSee('Matching Silk Suit');
        $response->assertSee('GNB-MATCH-M-RD');
        $response->assertDontSee('Unrelated Cotton Suit');
    }

    public function test_inventory_pagination_uses_bootstrap_markup_and_preserves_filters(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $product = Product::factory()->create(['name' => 'Paginated Suit']);
        $store = Store::factory()->create();

        foreach (range(1, 21) as $variantNumber) {
            $variant = ProductVariant::factory()->for($product)->create([
                'size' => 'Size '.$variantNumber,
                'colour' => 'Maroon',
            ]);

            Inventory::factory()
                ->for($variant, 'variant')
                ->for($store)
                ->create([
                    'quantity_on_hand' => 20,
                    'quantity_reserved' => 0,
                    'reorder_level' => 5,
                ]);
        }

        $response = $this->actingAs($manager)->get(route('admin.inventory.index', [
            'stock_status' => 'healthy',
        ]));

        $response->assertOk();
        $response->assertSee('class="pagination"', false);
        $response->assertSee('class="page-item active"', false);
        $response->assertSee('stock_status=healthy&amp;page=2', false);
        $response->assertSee('Showing');
        $response->assertSee('21');
    }

    public function test_inventory_manager_posts_stock_increase_with_movement_and_audit_records(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $inventory = $this->createInventory([
            'quantity_on_hand' => 10,
            'quantity_reserved' => 2,
        ]);

        $response = $this->actingAs($manager)->post(
            route('admin.inventory.adjustments.store', $inventory),
            $this->adjustmentPayload([
                'direction' => StockAdjustmentDirection::Add->value,
                'quantity' => 5,
            ]),
        );

        $response->assertRedirectToRoute('admin.inventory.adjustments.create', $inventory);
        $this->assertDatabaseHas('inventories', [
            'id' => $inventory->id,
            'quantity_on_hand' => 15,
            'version' => 1,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_id' => $inventory->id,
            'actor_id' => $manager->id,
            'movement_type' => StockMovementType::Adjustment->value,
            'quantity_change' => 5,
            'quantity_before' => 10,
            'quantity_after' => 15,
            'reason_code' => StockAdjustmentReason::StockCount->value,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'inventory.adjusted',
            'auditable_id' => $inventory->id,
        ]);
    }

    public function test_damage_reduces_stock_and_creates_damage_movement(): void
    {
        $administrator = User::factory()->admin()->create();
        $inventory = $this->createInventory(['quantity_on_hand' => 9]);

        $response = $this->actingAs($administrator)->post(
            route('admin.inventory.adjustments.store', $inventory),
            $this->adjustmentPayload([
                'adjustment_type' => InventoryAdjustmentType::Damage->value,
                'direction' => StockAdjustmentDirection::Remove->value,
                'quantity' => 2,
                'reason_code' => StockAdjustmentReason::Damaged->value,
                'note' => 'Two pieces were damaged during handling.',
            ]),
        );

        $response->assertRedirectToRoute('admin.inventory.adjustments.create', $inventory);
        $this->assertDatabaseHas('inventories', ['id' => $inventory->id, 'quantity_on_hand' => 7]);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_id' => $inventory->id,
            'movement_type' => StockMovementType::Damage->value,
            'quantity_change' => -2,
            'quantity_after' => 7,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'inventory.damaged',
            'auditable_id' => $inventory->id,
        ]);
    }

    public function test_adjustment_cannot_reduce_stock_below_reserved_quantity(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $inventory = $this->createInventory([
            'quantity_on_hand' => 8,
            'quantity_reserved' => 5,
        ]);

        $response = $this->actingAs($manager)->post(
            route('admin.inventory.adjustments.store', $inventory),
            $this->adjustmentPayload([
                'direction' => StockAdjustmentDirection::Remove->value,
                'quantity' => 4,
            ]),
        );

        $response->assertSessionHasErrors([
            'quantity' => 'The adjustment cannot reduce stock below the reserved quantity.',
        ]);
        $this->assertDatabaseHas('inventories', [
            'id' => $inventory->id,
            'quantity_on_hand' => 8,
            'version' => 0,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_invalid_damage_direction_is_rejected_without_changes(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $inventory = $this->createInventory(['quantity_on_hand' => 8]);

        $response = $this->actingAs($manager)->post(
            route('admin.inventory.adjustments.store', $inventory),
            $this->adjustmentPayload([
                'adjustment_type' => InventoryAdjustmentType::Damage->value,
                'direction' => StockAdjustmentDirection::Add->value,
                'reason_code' => StockAdjustmentReason::Damaged->value,
            ]),
        );

        $response->assertSessionHasErrors([
            'adjustment_type' => 'Damaged stock must decrease quantity with the damaged-stock reason.',
        ]);
        $this->assertDatabaseHas('inventories', ['id' => $inventory->id, 'quantity_on_hand' => 8]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_inventory_manager_updates_low_stock_threshold_with_audit_record(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $inventory = $this->createInventory(['reorder_level' => 5]);

        $response = $this->actingAs($manager)->put(
            route('admin.inventory.threshold.update', $inventory),
            ['reorder_level' => 12],
        );

        $response->assertRedirectToRoute('admin.inventory.adjustments.create', $inventory);
        $this->assertDatabaseHas('inventories', ['id' => $inventory->id, 'reorder_level' => 12]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $manager->id,
            'event' => 'inventory.threshold_updated',
            'auditable_id' => $inventory->id,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_movement_history_filters_by_store_and_escapes_notes(): void
    {
        $manager = User::factory()->inventoryManager()->create();
        $inventory = $this->createInventory();
        StockMovement::factory()->for($inventory)->create([
            'product_variant_id' => $inventory->product_variant_id,
            'store_id' => $inventory->store_id,
            'actor_id' => $manager->id,
            'note' => "Count <script>alert('xss')</script>",
        ]);
        $otherInventory = $this->createInventory();
        StockMovement::factory()->for($otherInventory)->create([
            'product_variant_id' => $otherInventory->product_variant_id,
            'store_id' => $otherInventory->store_id,
            'actor_id' => $manager->id,
            'note' => 'Other store movement',
        ]);

        $response = $this->actingAs($manager)->get(route('admin.stock-movements.index', [
            'store_id' => $inventory->store_id,
        ]));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
        $response->assertDontSee('Other store movement');
    }

    public function test_posted_stock_movement_cannot_be_changed(): void
    {
        $inventory = $this->createInventory();
        $movement = StockMovement::factory()->for($inventory)->create([
            'product_variant_id' => $inventory->product_variant_id,
            'store_id' => $inventory->store_id,
        ]);

        $this->expectException(LogicException::class);

        $movement->update(['note' => 'Tampered note']);
    }

    /** @param array<string, int|string> $overrides */
    private function createInventory(array $overrides = []): Inventory
    {
        $product = Product::factory()->create([
            'name' => $overrides['product_name'] ?? 'Silk Saree',
        ]);
        $variant = ProductVariant::factory()->for($product)->create();
        $store = Store::factory()->create();

        return Inventory::factory()->for($variant, 'variant')->for($store)->create([
            'quantity_on_hand' => $overrides['quantity_on_hand'] ?? 10,
            'quantity_reserved' => $overrides['quantity_reserved'] ?? 0,
            'reorder_level' => $overrides['reorder_level'] ?? 5,
            'version' => 0,
        ]);
    }

    /** @param array<string, int|string> $overrides */
    private function adjustmentPayload(array $overrides = []): array
    {
        return array_replace([
            'adjustment_type' => InventoryAdjustmentType::Correction->value,
            'direction' => StockAdjustmentDirection::Remove->value,
            'quantity' => 1,
            'reason_code' => StockAdjustmentReason::StockCount->value,
            'note' => 'Corrected after a physical stock count.',
        ], $overrides);
    }
}
