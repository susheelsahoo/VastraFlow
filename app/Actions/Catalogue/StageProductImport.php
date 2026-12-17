<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductImportBatchStatus;
use App\Models\AuditLog;
use App\Models\ProductImportBatch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class StageProductImport
{
    public function __construct(
        private readonly ImportProductsFromSpreadsheet $importProducts,
        private readonly ReleaseDiscardedProductIdentifiers $releaseDiscardedProductIdentifiers,
    ) {}

    public function handle(UploadedFile $file, User $actor, Request $request): ProductImportBatch
    {
        $this->releaseDiscardedProductIdentifiers->handle();
        $preview = $this->importProducts->preview($file);

        return DB::transaction(function () use ($file, $preview, $actor, $request): ProductImportBatch {
            $batch = ProductImportBatch::query()->create([
                'created_by' => $actor->id,
                'original_filename' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'status' => ProductImportBatchStatus::PendingReview,
                'product_count' => $preview['products'],
                'variant_count' => $preview['variants'],
                'preview_data' => $preview,
            ]);
            $productIds = $this->importProducts->stagePendingProducts($file, $batch, $actor, $request, $preview);
            $preview['items'] = array_map(
                fn (array $item): array => [
                    ...$item,
                    'product_id' => $productIds[$item['product_code']],
                ],
                $preview['items'],
            );
            $batch->update(['preview_data' => $preview]);

            AuditLog::record(
                event: 'catalogue.product_import.staged',
                actor: $actor,
                auditable: $batch,
                newValues: [
                    'status' => $batch->status->value,
                    'product_count' => $batch->product_count,
                    'variant_count' => $batch->variant_count,
                    'original_filename' => $batch->original_filename,
                ],
                request: $request,
            );

            return $batch;
        });
    }
}
