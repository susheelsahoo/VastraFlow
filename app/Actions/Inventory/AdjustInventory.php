<?php

namespace App\Actions\Inventory;

use App\Enums\InventoryAdjustmentType;
use App\Enums\ProductStatus;
use App\Enums\StockAdjustmentDirection;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdjustInventory
{
    /** @param array<string, mixed> $attributes */
    public function handle(
        Inventory $inventory,
        array $attributes,
        User $actor,
        Request $request,
    ): StockMovement {
        return DB::transaction(function () use ($inventory, $attributes, $actor, $request): StockMovement {
            $variant = ProductVariant::query()->findOrFail($inventory->product_variant_id);
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($variant->product_id);
            if ($product->trashed()) {
                throw ValidationException::withMessages([
                    'inventory' => 'Deleted products cannot have their inventory adjusted.',
                ]);
            }
            if ($product->status === ProductStatus::PendingReview) {
                throw ValidationException::withMessages([
                    'inventory' => 'Approve Pending Review products before adjusting their stock.',
                ]);
            }

            $inventory = Inventory::query()->lockForUpdate()->findOrFail($inventory->id);
            $type = InventoryAdjustmentType::from((string) $attributes['adjustment_type']);
            $direction = StockAdjustmentDirection::from((string) $attributes['direction']);
            $quantityChange = $direction === StockAdjustmentDirection::Add
                ? (int) $attributes['quantity']
                : -((int) $attributes['quantity']);
            $quantityAfter = $inventory->quantity_on_hand + $quantityChange;

            if ($quantityAfter < $inventory->quantity_reserved) {
                throw ValidationException::withMessages([
                    'quantity' => 'The adjustment cannot reduce stock below the reserved quantity.',
                ]);
            }

            $oldValues = [
                'quantity_on_hand' => $inventory->quantity_on_hand,
                'quantity_reserved' => $inventory->quantity_reserved,
                'version' => $inventory->version,
            ];
            $quantityBefore = $inventory->quantity_on_hand;
            $inventory->update([
                'quantity_on_hand' => $quantityAfter,
                'version' => $inventory->version + 1,
            ]);

            $movement = StockMovement::query()->create([
                'inventory_id' => $inventory->id,
                'product_variant_id' => $inventory->product_variant_id,
                'store_id' => $inventory->store_id,
                'actor_id' => $actor->id,
                'movement_type' => $type === InventoryAdjustmentType::Damage
                    ? StockMovementType::Damage
                    : StockMovementType::Adjustment,
                'quantity_change' => $quantityChange,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'reason_code' => $attributes['reason_code'],
                'note' => $attributes['note'],
                'occurred_at' => now(),
            ]);

            AuditLog::record(
                event: $type === InventoryAdjustmentType::Damage ? 'inventory.damaged' : 'inventory.adjusted',
                actor: $actor,
                auditable: $inventory,
                oldValues: $oldValues,
                newValues: [
                    'quantity_on_hand' => $quantityAfter,
                    'quantity_reserved' => $inventory->quantity_reserved,
                    'version' => $inventory->version,
                    'movement_id' => $movement->id,
                    'reason_code' => $attributes['reason_code'],
                    'note' => $attributes['note'],
                ],
                request: $request,
            );

            return $movement;
        });
    }
}
