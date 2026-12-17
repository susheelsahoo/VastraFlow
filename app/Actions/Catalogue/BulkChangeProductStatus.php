<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductStatus;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BulkChangeProductStatus
{
    /**
     * @param  list<int>  $productIds
     */
    public function handle(
        array $productIds,
        ProductStatus $status,
        User $actor,
        Request $request,
    ): int {
        return DB::transaction(function () use ($productIds, $status, $actor, $request): int {
            $products = Product::query()
                ->whereKey($productIds)
                ->whereIn('status', [ProductStatus::Draft, ProductStatus::Published])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $updatedCount = 0;

            foreach ($products as $product) {
                if ($product->status === $status) {
                    continue;
                }

                $oldValues = [
                    'status' => $product->status->value,
                    'published_at' => $product->published_at?->toISOString(),
                ];
                $product->status = $status;
                $product->published_at = $status === ProductStatus::Published
                    ? ($product->published_at ?? now())
                    : null;
                $product->save();

                AuditLog::record(
                    event: 'catalogue.product.status_bulk_changed',
                    actor: $actor,
                    auditable: $product,
                    oldValues: $oldValues,
                    newValues: [
                        'status' => $product->status->value,
                        'published_at' => $product->published_at?->toISOString(),
                    ],
                    request: $request,
                );
                $updatedCount++;
            }

            return $updatedCount;
        });
    }
}
