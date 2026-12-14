<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorefrontProductController extends Controller
{
    public function __invoke(Product $product): View
    {
        abort_unless($product->status === ProductStatus::Published, 404);

        $product->load([
            'category:id,name',
            'images',
            'variants' => fn (HasMany $query): HasMany => $query
                ->where('is_active', true)
                ->with('inventories:id,product_variant_id,quantity_on_hand,quantity_reserved'),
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

        return view('storefront.product-preview', [
            'product' => $product,
            'publicPreview' => true,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
