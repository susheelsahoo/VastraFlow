<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductImportBatchStatus;
use App\Models\AuditLog;
use App\Models\ProductImportBatch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PrepareLegacyProductImportBatch
{
    public function __construct(private readonly ImportProductsFromSpreadsheet $importProducts) {}

    public function handle(ProductImportBatch $batch, User $actor, Request $request): void
    {
        $storedPath = DB::transaction(function () use ($batch, $actor, $request): ?string {
            $batch = ProductImportBatch::query()
                ->whereKey($batch->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $items = $batch->preview_data['items'] ?? [];
            $isLegacyBatch = $batch->status === ProductImportBatchStatus::PendingReview
                && $batch->file_path !== null
                && $items !== []
                && ! collect($items)->contains(fn (array $item): bool => isset($item['product_id']));

            if (! $isLegacyBatch) {
                throw ValidationException::withMessages([
                    'batch' => 'This upload batch is already prepared for product-by-product review.',
                ]);
            }

            $disk = Storage::disk('local');
            if (! $disk->exists($batch->file_path)) {
                throw ValidationException::withMessages([
                    'batch' => 'The original workbook is unavailable. Upload it again to create a new review batch.',
                ]);
            }

            $storedPath = $batch->file_path;
            $file = new UploadedFile(
                $disk->path($storedPath),
                $batch->original_filename,
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true,
            );
            $preview = $this->importProducts->preview($file);
            $productIds = $this->importProducts->stagePendingProducts($file, $batch, $actor, $request, $preview);
            $preview['items'] = array_map(
                fn (array $item): array => [
                    ...$item,
                    'product_id' => $productIds[$item['product_code']],
                ],
                $preview['items'],
            );

            $batch->update([
                'file_path' => null,
                'product_count' => $preview['products'],
                'variant_count' => $preview['variants'],
                'preview_data' => $preview,
            ]);
            AuditLog::record(
                event: 'catalogue.product_import.legacy_batch_prepared',
                actor: $actor,
                auditable: $batch,
                newValues: [
                    'status' => $batch->status->value,
                    'product_count' => $batch->product_count,
                    'variant_count' => $batch->variant_count,
                ],
                request: $request,
            );

            return $storedPath;
        });

        if (is_string($storedPath)) {
            Storage::disk('local')->delete($storedPath);
        }
    }
}
