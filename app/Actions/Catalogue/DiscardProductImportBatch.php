<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductStatus;
use App\Models\AuditLog;
use App\Models\ProductImportBatch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DiscardProductImportBatch
{
    public function __construct(private readonly DeletePendingReviewProduct $deletePendingReviewProduct) {}

    public function handle(ProductImportBatch $batch, User $actor, Request $request): int
    {
        $legacyFilePath = null;
        $removedCount = DB::transaction(function () use ($batch, $actor, $request, &$legacyFilePath): int {
            $batch = ProductImportBatch::query()
                ->whereKey($batch->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $pendingProducts = $batch->products()
                ->where('status', ProductStatus::PendingReview)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($pendingProducts->isEmpty()) {
                if ($batch->status !== ProductImportBatchStatus::PendingReview || $batch->file_path === null) {
                    throw ValidationException::withMessages([
                        'batch' => 'This batch has no products waiting for review.',
                    ]);
                }

                $legacyFilePath = $batch->file_path;
                $batch->update([
                    'file_path' => null,
                    'status' => ProductImportBatchStatus::Discarded,
                    'discarded_at' => now(),
                ]);
            }

            $pendingCount = $pendingProducts->count();
            foreach ($pendingProducts as $product) {
                $this->deletePendingReviewProduct->handle($product, $actor, $request);
            }

            AuditLog::record(
                event: 'catalogue.product_import.pending_products_discarded',
                actor: $actor,
                auditable: $batch,
                newValues: [
                    'status' => $batch->fresh()->status->value,
                    'product_count' => $pendingCount,
                ],
                request: $request,
            );

            return $pendingCount;
        });

        if (is_string($legacyFilePath)) {
            Storage::disk('local')->delete($legacyFilePath);
        }

        return $removedCount;
    }
}
