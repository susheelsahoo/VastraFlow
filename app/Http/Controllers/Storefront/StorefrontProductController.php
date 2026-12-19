<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorefrontProductController extends Controller
{
    public function __invoke(string $slug, StorefrontController $storefront): View
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('products', fn (Builder $query): Builder => $query->where('status', ProductStatus::Published))
            ->first();

        if ($category !== null) {
            return $storefront->categoryProducts($category);
        }

        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', ProductStatus::Published)
            ->first();

        if ($product === null) {
            $emptyActiveCategory = Category::query()
                ->where('slug', $slug)
                ->where('is_active', true)
                ->first();

            if ($emptyActiveCategory !== null) {
                return $storefront->categoryProducts($emptyActiveCategory);
            }

            abort(404);
        }

        $product->load([
            'category:id,name,slug',
            'images',
            'variants' => fn (HasMany $query): HasMany => $query
                ->where('is_active', true)
                ->with(['inventories' => fn ($inventories) => $inventories
                    ->whereHas('store', fn ($storeQuery) => $storeQuery->where('is_active', true))]),
        ]);
        $product->load(['reviews' => fn ($query) => $query->where('is_approved', true)->latest()]);
        $product->loadCount(['reviews as approved_reviews_count' => fn ($query) => $query->where('is_approved', true)]);
        $product->loadAvg('reviews as reviews_avg_rating', 'rating');

        $relatedProducts = Product::query()
            ->whereKeyNot($product->getKey())
            ->where('category_id', $product->category_id)
            ->where('status', ProductStatus::Published->value)
            ->with(['category:id,name', 'images'])
            ->latest('published_at')
            ->limit(4)
            ->get();

        if ($relatedProducts->count() < 4) {
            $collectionIds = $product->collections()->pluck('product_collections.id');

            if ($collectionIds->isNotEmpty()) {
                $collectionProducts = Product::query()
                    ->whereKeyNot($product->getKey())
                    ->whereNotIn('id', $relatedProducts->modelKeys())
                    ->where('status', ProductStatus::Published->value)
                    ->whereHas('collections', fn (Builder $query): Builder => $query->whereIn('product_collections.id', $collectionIds))
                    ->with(['category:id,name', 'images'])
                    ->latest('published_at')
                    ->limit(4 - $relatedProducts->count())
                    ->get();

                $relatedProducts = $relatedProducts->concat($collectionProducts);
            }
        }

        if ($relatedProducts->count() < 4) {
            $additionalProducts = Product::query()
                ->whereKeyNot($product->getKey())
                ->whereNotIn('id', $relatedProducts->modelKeys())
                ->where('status', ProductStatus::Published->value)
                ->with(['category:id,name', 'images'])
                ->latest('published_at')
                ->limit(4 - $relatedProducts->count())
                ->get();

            $relatedProducts = $relatedProducts->concat($additionalProducts);
        }

        return view('storefront.product-preview', [
            'product' => $product,
            'publicPreview' => true,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
