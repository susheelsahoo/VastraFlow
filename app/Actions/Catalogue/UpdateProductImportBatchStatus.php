<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductImportBatchStatus;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductImportBatch;

class UpdateProductImportBatchStatus
{
    public function handle(ProductImportBatch $batch): ProductImportBatch
    {
        $products = Product::query()->whereBelongsTo($batch, 'importBatch');
        $pendingCount = (clone $products)->where('status', ProductStatus::PendingReview)->count();
        $approvedCount = (clone $products)
            ->whereIn('status', [ProductStatus::Draft, ProductStatus::Published])
            ->count();

        $status = match (true) {
            $pendingCount > 0 && $approvedCount > 0 => ProductImportBatchStatus::PartiallyApproved,
            $pendingCount > 0 => ProductImportBatchStatus::PendingReview,
            $approvedCount > 0 => ProductImportBatchStatus::Completed,
            default => ProductImportBatchStatus::Discarded,
        };

        $batch->update([
            'status' => $status,
            'committed_at' => $status === ProductImportBatchStatus::Completed
                ? ($batch->committed_at ?? now())
                : null,
            'discarded_at' => $status === ProductImportBatchStatus::Discarded
                ? ($batch->discarded_at ?? now())
                : null,
        ]);

        return $batch->refresh();
    }
}
