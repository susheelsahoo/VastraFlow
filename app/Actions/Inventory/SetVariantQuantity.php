<?php

namespace App\Actions\Inventory;

use App\Enums\ProductStatus;
use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetVariantQuantity
{
    public function handle(
        ProductVariant $variant,
        Store $store,
        int $quantity,
        User $actor,
        StockMovementType $movementType,
        string $reasonCode,
        ?string $note = null,
        ?int $productImportBatchId = null,
    ): Inventory {
        return DB::transaction(function () use ($variant, $store, $quantity, $actor, $movementType, $reasonCode, $note, $productImportBatchId): Inventory {
            $inventoryId = Inventory::query()->firstOrCreate(
                ['product_variant_id' => $variant->id, 'store_id' => $store->id],
                [
                    'quantity_on_hand' => 0,
                    'quantity_reserved' => 0,
                    'reorder_level' => (int) (WebsiteSetting::query()->value('default_low_stock_threshold') ?? 5),
                    'version' => 0,
                ],
            )->id;

            $inventory = Inventory::query()->lockForUpdate()->findOrFail($inventoryId);
            if ($quantity < $inventory->quantity_reserved) {
                throw ValidationException::withMessages([
                    'variants' => 'Quantity on hand cannot be lower than the reserved quantity.',
                ]);
            }

            $quantityBefore = $inventory->quantity_on_hand;
            if ($quantity > $quantityBefore
                && $variant->product()->where('status', ProductStatus::PendingReview)->exists()) {
                throw ValidationException::withMessages([
                    'variants' => 'Approve this Pending Review product before adding stock.',
                ]);
            }

            $quantityChange = $quantity - $quantityBefore;
            if ($quantityChange === 0) {
                return $inventory;
            }

            $inventory->update([
                'quantity_on_hand' => $quantity,
                'version' => $inventory->version + 1,
            ]);

            StockMovement::query()->create([
                'inventory_id' => $inventory->id,
                'product_variant_id' => $variant->id,
                'store_id' => $store->id,
                'actor_id' => $actor->id,
                'product_import_batch_id' => $productImportBatchId,
                'movement_type' => $movementType,
                'quantity_change' => $quantityChange,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantity,
                'reason_code' => $reasonCode,
                'note' => $note,
                'occurred_at' => now(),
            ]);

            return $inventory->refresh();
        });
    }
}
