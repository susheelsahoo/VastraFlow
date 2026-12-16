<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\ProductImportBatch;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use Illuminate\Support\Collection;

class ReconcileProductImportBatch
{
    /**
     * @return array{
     *     status: string,
     *     is_balanced: bool,
     *     expected_products: int,
     *     actual_products: int,
     *     expected_variants: int,
     *     actual_variants: int,
     *     pending_products: int,
     *     removed_products: int,
     *     stores: list<array{store_id: int, name: string, expected_approved: int, recorded: int, variance: int}>
     * }|null
     */
    public function handle(ProductImportBatch $batch): ?array
    {
        $items = collect($batch->preview_data['items'] ?? []);
        if ($items->isEmpty() || $items->contains(fn (array $item): bool => ! isset($item['product_id']))) {
            return null;
        }

        $products = Product::withTrashed()
            ->where('product_import_batch_id', $batch->getKey())
            ->get()
            ->keyBy('id');
        $productIds = $products->keys()->all();
        $actualVariants = ProductVariant::query()->whereIn('product_id', $productIds)->count();
        $pendingProducts = $products->filter(fn (Product $product): bool => ! $product->trashed()
            && $product->status === ProductStatus::PendingReview)->count();
        $removedProducts = $products->filter(fn (Product $product): bool => $product->trashed())->count();
        $approvedIds = $products->filter(fn (Product $product): bool => ! $product->trashed()
            && in_array($product->status, [ProductStatus::Draft, ProductStatus::Published], true))
            ->keys()
            ->map(fn ($id): int => (int) $id)
            ->all();

        $expectedByStore = $this->expectedApprovedQuantities($items, $approvedIds);
        $stores = Store::query()
            ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
            ->orderBy('code')
            ->get(['id', 'code', 'name']);
        $recordedByStore = StockMovement::query()
            ->where('product_import_batch_id', $batch->getKey())
            ->where('movement_type', StockMovementType::OpeningStock->value)
            ->selectRaw('store_id, SUM(quantity_change) AS total_quantity')
            ->groupBy('store_id')
            ->pluck('total_quantity', 'store_id');

        $storeReconciliation = $stores->map(function (Store $store) use ($expectedByStore, $recordedByStore): array {
            $expected = $expectedByStore[$store->code] ?? 0;
            $recorded = (int) ($recordedByStore[$store->getKey()] ?? 0);

            return [
                'store_id' => (int) $store->getKey(),
                'name' => $store->name,
                'expected_approved' => $expected,
                'recorded' => $recorded,
                'variance' => $expected - $recorded,
            ];
        })->values()->all();

        $recordsMatch = $products->count() === (int) $batch->product_count
            && $actualVariants === (int) $batch->variant_count;
        $quantitiesMatch = collect($storeReconciliation)->every(fn (array $store): bool => $store['variance'] === 0);
        $isBalanced = $recordsMatch && $quantitiesMatch;
        $status = $pendingProducts > 0
            ? 'Awaiting approval'
            : ($isBalanced ? 'Reconciled' : 'Review needed');

        return [
            'status' => $status,
            'is_balanced' => $isBalanced,
            'expected_products' => (int) $batch->product_count,
            'actual_products' => $products->count(),
            'expected_variants' => (int) $batch->variant_count,
            'actual_variants' => $actualVariants,
            'pending_products' => $pendingProducts,
            'removed_products' => $removedProducts,
            'stores' => $storeReconciliation,
        ];
    }

    /** @param Collection<int, array<string, mixed>> $items
     * @param  list<int>  $approvedProductIds
     * @return array<string, int>
     */
    private function expectedApprovedQuantities(Collection $items, array $approvedProductIds): array
    {
        $quantities = [
            Store::STORE_ONE_CODE => 0,
            Store::STORE_TWO_CODE => 0,
        ];

        foreach ($items as $item) {
            if (! in_array((int) $item['product_id'], $approvedProductIds, true)) {
                continue;
            }

            foreach ($item['variants'] as $variant) {
                $quantities[Store::STORE_ONE_CODE] += (int) $variant['store_one_quantity'];
                $quantities[Store::STORE_TWO_CODE] += (int) $variant['store_two_quantity'];
            }
        }

        return $quantities;
    }
}
