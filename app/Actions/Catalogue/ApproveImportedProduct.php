<?php

namespace App\Actions\Catalogue;

use App\Actions\Inventory\SetVariantQuantity;
use App\Enums\ProductStatus;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductImportBatch;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveImportedProduct
{
    public function __construct(
        private readonly SetVariantQuantity $setVariantQuantity,
        private readonly UpdateProductImportBatchStatus $updateBatchStatus,
    ) {}

    public function handle(
        ProductImportBatch $batch,
        Product $product,
        User $actor,
        Request $request,
    ): Product {
        return DB::transaction(function () use ($batch, $product, $actor, $request): Product {
            $batch = ProductImportBatch::query()
                ->whereKey($batch->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $product = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->product_import_batch_id !== $batch->id
                || $product->status !== ProductStatus::PendingReview) {
                throw ValidationException::withMessages([
                    'product' => 'Only a Pending Review product in this batch can be approved.',
                ]);
            }

            $item = collect($batch->preview_data['items'] ?? [])
                ->firstWhere('product_id', (int) $product->id);
            if (! is_array($item)) {
                throw ValidationException::withMessages([
                    'product' => 'The import batch review details for this product are unavailable.',
                ]);
            }

            $stores = Store::query()
                ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
                ->where('is_active', true)
                ->get()
                ->keyBy('code');
            if ($stores->count() !== 2) {
                throw ValidationException::withMessages([
                    'product' => 'Both active stores are required before opening stock can be approved.',
                ]);
            }

            $variants = $product->variants()->orderBy('id')->lockForUpdate()->get()->keyBy('sku');
            if ($variants->count() !== count($item['variants'])) {
                throw ValidationException::withMessages([
                    'product' => 'The staged variants no longer match this product. The product was not approved.',
                ]);
            }

            $oldValues = ['status' => $product->status->value];
            $product->update([
                'status' => ProductStatus::Draft,
                'published_at' => null,
            ]);

            foreach ($item['variants'] as $variantPreview) {
                $variant = $variants->get($variantPreview['sku']);
                if ($variant === null) {
                    throw ValidationException::withMessages([
                        'product' => 'A staged variant no longer matches the review details. The product was not approved.',
                    ]);
                }

                foreach ([
                    Store::STORE_ONE_CODE => (int) $variantPreview['store_one_quantity'],
                    Store::STORE_TWO_CODE => (int) $variantPreview['store_two_quantity'],
                ] as $storeCode => $quantity) {
                    $this->setVariantQuantity->handle(
                        variant: $variant,
                        store: $stores->get($storeCode),
                        quantity: $quantity,
                        actor: $actor,
                        movementType: StockMovementType::OpeningStock,
                        reasonCode: 'initial_import',
                        note: 'Opening quantity from product import batch '.$batch->id,
                        productImportBatchId: $batch->id,
                    );
                }
            }

            AuditLog::record(
                event: 'catalogue.product_import.product_approved',
                actor: $actor,
                auditable: $product,
                oldValues: $oldValues,
                newValues: [
                    'status' => $product->status->value,
                    'import_batch_id' => $batch->id,
                    'opening_stock' => [
                        Store::STORE_ONE_CODE => array_sum(array_column($item['variants'], 'store_one_quantity')),
                        Store::STORE_TWO_CODE => array_sum(array_column($item['variants'], 'store_two_quantity')),
                    ],
                ],
                request: $request,
            );

            $this->updateBatchStatus->handle($batch);

            return $product->refresh();
        });
    }
}
