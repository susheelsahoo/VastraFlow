<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Gate;

class ProductPreviewController extends Controller
{
    public function __invoke(Product $product): View
    {
        Gate::authorize('view', $product);

        $product->load([
            'category:id,name,slug',
            'images',
            'variants' => fn (HasMany $query): HasMany => $query
                ->where('is_active', true)
                ->with(['inventories' => fn ($inventories) => $inventories
                    ->whereHas('store', fn ($storeQuery) => $storeQuery->where('is_active', true))
                    ->with('store:id,name')]),
        ]);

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
            'publicPreview' => false,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
