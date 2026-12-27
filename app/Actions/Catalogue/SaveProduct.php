<?php

namespace App\Actions\Catalogue;

use App\Actions\Inventory\SetVariantQuantity;
use App\Enums\ProductStatus;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Services\MediaOptimizer;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SaveProduct
{
    public function __construct(
        private readonly SetVariantQuantity $setVariantQuantity,
        private readonly MediaOptimizer $mediaOptimizer,
    ) {}

    /** @param array<string, mixed> $attributes */
    public function handle(
        array $attributes,
        User $actor,
        Request $request,
        ?Product $product = null,
    ): Product {
        $storedPaths = [];
        $pathsToDelete = [];

        try {
            $product = DB::transaction(function () use (
                $attributes,
                $actor,
                $request,
                $product,
                &$storedPaths,
                &$pathsToDelete,
            ): Product {
                $isNew = $product === null;
                $product ??= new Product;
                $oldValues = $isNew ? [] : $this->auditValues($product->loadMissing(['collections', 'variants.inventories']));

                $status = ProductStatus::from((string) $attributes['status']);
                $productAttributes = Arr::only($attributes, [
                    'category_id',
                    'name',
                    'slug',
                    'description',
                    'price',
                    'original_price',
                    'currency',
                    'classification',
                    'status',
                ]);
                $productAttributes['published_at'] = $status === ProductStatus::Published
                    ? ($product->published_at ?? now())
                    : null;

                $uploadedVideoPath = trim((string) ($attributes['uploaded_video_path'] ?? ''));
                $shouldRemoveVideo = ! empty($attributes['remove_video']);

                if ($shouldRemoveVideo && $product->video_path) {
                    $pathsToDelete[] = $product->video_path;
                    $productAttributes['video_path'] = null;
                }

                if ($uploadedVideoPath !== '' && Storage::disk('public')->exists($uploadedVideoPath)) {
                    $finalVideoPath = 'products/videos/'.basename($uploadedVideoPath);
                    Storage::disk('public')->makeDirectory('products/videos');
                    Storage::disk('public')->move($uploadedVideoPath, $finalVideoPath);
                    $storedPaths[] = $finalVideoPath;

                    if ($product->video_path && $product->video_path !== $finalVideoPath && ! $shouldRemoveVideo) {
                        $pathsToDelete[] = $product->video_path;
                    }

                    $productAttributes['video_path'] = $finalVideoPath;
                }

                $product->fill($productAttributes)->save();
                $product->collections()->sync($attributes['collection_ids'] ?? []);
                $this->saveVariants($product, $attributes, $actor);

                $removeIds = array_map('intval', $attributes['remove_image_ids'] ?? []);
                if ($removeIds !== []) {
                    $images = $product->images()->whereKey($removeIds)->get();
                    $pathsToDelete = $images->pluck('path')->all();
                    $product->images()->whereKey($removeIds)->delete();
                }

                foreach ($attributes['image_sort_order'] ?? [] as $imageId => $sortOrder) {
                    $product->images()->whereKey((int) $imageId)->update(['sort_order' => (int) $sortOrder]);
                }

                $nextSortOrder = ((int) $product->images()->max('sort_order')) + 1;
                /** @var list<UploadedFile> $uploadedImages */
                $uploadedImages = $request->file('images', []);
                foreach ($uploadedImages as $index => $uploadedImage) {
                    $path = $this->mediaOptimizer->storeOptimizedImage(
                        $uploadedImage,
                        'products',
                        'public',
                        (int) config('media.image.max_dimension', 1600),
                    );
                    $storedPaths[] = $path;
                    $product->images()->create([
                        'path' => $path,
                        'alt_text' => $attributes['image_alt_texts'][$index] ?? $product->name,
                        'sort_order' => $nextSortOrder++,
                    ]);
                }

                $product->load(['collections:id,name', 'images', 'variants.inventories']);
                AuditLog::record(
                    event: $isNew ? 'catalogue.product.created' : 'catalogue.product.updated',
                    actor: $actor,
                    auditable: $product,
                    oldValues: $oldValues,
                    newValues: $this->auditValues($product),
                    request: $request,
                );

                return $product;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }

        Storage::disk('public')->delete($pathsToDelete);

        return $product;
    }

    /** @return array<string, mixed> */
    private function auditValues(Product $product): array
    {
        return [
            ...Arr::only($product->getAttributes(), [
                'category_id',
                'name',
                'slug',
                'description',
                'video_path',
                'price',
                'original_price',
                'currency',
                'classification',
                'status',
                'published_at',
            ]),
            'collection_ids' => $product->collections->modelKeys(),
            'image_paths' => $product->images->pluck('path')->all(),
            'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'size' => $variant->size,
                'colour' => $variant->colour,
                'quantities' => $variant->inventories->pluck('quantity_on_hand', 'store_id')->all(),
            ])->all(),
        ];
    }

    /** @param array<string, mixed> $attributes */
    private function saveVariants(Product $product, array $attributes, User $actor): void
    {
        $stores = Store::query()
            ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        foreach ($attributes['variants'] as $variantAttributes) {
            $isNew = empty($variantAttributes['id']);
            $variant = $isNew
                ? $product->variants()->create([
                    'sku' => $variantAttributes['sku'],
                    'barcode' => $variantAttributes['barcode'],
                    'size' => $variantAttributes['size'],
                    'colour' => $variantAttributes['colour'],
                    'is_active' => true,
                ])
                : $product->variants()->findOrFail((int) $variantAttributes['id']);

            if (! $isNew) {
                $variant->update(Arr::only($variantAttributes, ['sku', 'barcode', 'size', 'colour']));
            }

            foreach ($variantAttributes['quantities'] as $storeId => $quantity) {
                $store = $stores->get((int) $storeId);
                $this->setVariantQuantity->handle(
                    variant: $variant,
                    store: $store,
                    quantity: (int) $quantity,
                    actor: $actor,
                    movementType: $isNew ? StockMovementType::OpeningStock : StockMovementType::Adjustment,
                    reasonCode: $isNew ? 'catalogue_variant_created' : 'catalogue_product_updated',
                    note: $isNew
                        ? 'Opening quantity entered when the product variant was created.'
                        : $attributes['inventory_note'],
                );
            }
        }
    }
}
