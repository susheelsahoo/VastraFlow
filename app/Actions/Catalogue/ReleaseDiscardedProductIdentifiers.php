<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductVariant;

class ReleaseDiscardedProductIdentifiers
{
    public function handle(): void
    {
        Product::withTrashed()
            ->whereNotNull('deleted_at')
            ->where('status', ProductStatus::PendingReview)
            ->whereNotNull('product_import_batch_id')
            ->orderBy('id')
            ->each(function (Product $product): void {
                $product->update(['slug' => 'archived-product-'.$product->getKey()]);

                ProductVariant::query()
                    ->where('product_id', $product->getKey())
                    ->orderBy('id')
                    ->each(function (ProductVariant $variant): void {
                        $identifier = (string) $variant->getKey();
                        $variant->update([
                            'sku' => 'ARCHIVED-'.$identifier,
                            'barcode' => 'ARCHIVED-'.$identifier,
                        ]);
                    });
            });
    }
}
