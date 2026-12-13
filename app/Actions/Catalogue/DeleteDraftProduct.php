<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductStatus;
use App\Models\AuditLog;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteDraftProduct
{
    /**
     * Soft-delete a draft product while preserving catalogue and stock history.
     *
     * @throws ValidationException
     */
    public function handle(Product $product, User $actor, Request $request): void
    {
        DB::transaction(function () use ($product, $actor, $request): void {
            $product = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->status !== ProductStatus::Draft) {
                throw ValidationException::withMessages([
                    'product' => 'Only Draft products can be deleted.',
                ]);
            }

            $variantIds = ProductVariant::query()
                ->where('product_id', $product->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');
            $inventories = Inventory::query()
                ->whereIn('product_variant_id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'product_variant_id', 'store_id', 'quantity_on_hand', 'quantity_reserved']);

            if ($inventories->contains(fn (Inventory $inventory): bool => $inventory->quantity_on_hand > 0
                || $inventory->quantity_reserved > 0)) {
                throw ValidationException::withMessages([
                    'product' => 'This Draft product cannot be deleted while any stock is on hand or reserved. Set its store quantities to zero first.',
                ]);
            }

            $product->load(['variants.inventories']);
            $oldValues = [
                'name' => $product->name,
                'slug' => $product->slug,
                'status' => $product->status->value,
                'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                    'sku' => $variant->sku,
                    'barcode' => $variant->barcode,
                    'size' => $variant->size,
                    'colour' => $variant->colour,
                    'quantities' => $variant->inventories->mapWithKeys(fn (Inventory $inventory): array => [
                        $inventory->store_id => [
                            'quantity_on_hand' => $inventory->quantity_on_hand,
                            'quantity_reserved' => $inventory->quantity_reserved,
                        ],
                    ])->all(),
                ])->all(),
            ];

            $product->delete();

            AuditLog::record(
                event: 'catalogue.product.deleted',
                actor: $actor,
                auditable: $product,
                oldValues: $oldValues,
                newValues: ['deleted_at' => $product->deleted_at?->toISOString()],
                request: $request,
            );
        });
    }
}
