<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductStatus;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductImportBatch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeletePendingReviewProduct
{
    public function __construct(
        private readonly UpdateProductImportBatchStatus $updateBatchStatus,
        private readonly ReleaseDiscardedProductIdentifiers $releaseDiscardedProductIdentifiers,
    ) {}

    public function handle(Product $product, User $actor, Request $request): void
    {
        DB::transaction(function () use ($product, $actor, $request): void {
            $product = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            if ($product->status !== ProductStatus::PendingReview || $product->product_import_batch_id === null) {
                throw ValidationException::withMessages([
                    'product' => 'Only imported products waiting for review can be deleted.',
                ]);
            }

            $batch = ProductImportBatch::query()
                ->whereKey($product->product_import_batch_id)
                ->lockForUpdate()
                ->firstOrFail();
            $product->load('variants.inventories');
            $hasStock = $product->variants->contains(fn ($variant): bool => $variant->inventories->contains(
                fn ($inventory): bool => $inventory->quantity_on_hand > 0 || $inventory->quantity_reserved > 0,
            ));
            if ($hasStock) {
                throw ValidationException::withMessages([
                    'product' => 'This product cannot be removed while stock is on hand or reserved.',
                ]);
            }

            $oldValues = [
                'name' => $product->name,
                'status' => $product->status->value,
                'import_batch_id' => $batch->id,
            ];
            $product->delete();
            $this->updateBatchStatus->handle($batch);
            $this->releaseDiscardedProductIdentifiers->handle();

            AuditLog::record(
                event: 'catalogue.product_import.product_removed',
                actor: $actor,
                auditable: $product,
                oldValues: $oldValues,
                newValues: ['deleted_at' => $product->deleted_at?->toISOString()],
                request: $request,
            );
        });
    }
}
