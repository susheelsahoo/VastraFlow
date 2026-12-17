<?php

namespace App\Actions\Inventory;

use App\Models\AuditLog;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateInventoryThreshold
{
    public function handle(
        Inventory $inventory,
        int $reorderLevel,
        User $actor,
        Request $request,
    ): Inventory {
        return DB::transaction(function () use ($inventory, $reorderLevel, $actor, $request): Inventory {
            $variant = ProductVariant::query()->findOrFail($inventory->product_variant_id);
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($variant->product_id);
            if ($product->trashed()) {
                throw ValidationException::withMessages([
                    'inventory' => 'Deleted products cannot have their inventory threshold changed.',
                ]);
            }

            $inventory = Inventory::query()->lockForUpdate()->findOrFail($inventory->id);
            $oldValues = ['reorder_level' => $inventory->reorder_level];
            $inventory->update(['reorder_level' => $reorderLevel]);

            AuditLog::record(
                event: 'inventory.threshold_updated',
                actor: $actor,
                auditable: $inventory,
                oldValues: $oldValues,
                newValues: ['reorder_level' => $reorderLevel],
                request: $request,
            );

            return $inventory;
        });
    }
}
