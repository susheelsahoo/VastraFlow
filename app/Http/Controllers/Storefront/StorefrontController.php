<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

class StorefrontController extends Controller
{
    public function __invoke(): View
    {
        $products = $this->publishedProducts();

        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['products as published_products_count' => fn (Builder $query): Builder => $query
                ->where('status', ProductStatus::Published)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function (Category $category) use ($products): array {
                $firstProductImage = $products->firstWhere('category_id', $category->getKey())?->images->first()?->path;
                $imagePath = $category->image_path ?? $firstProductImage;

                return [
                    'name' => $category->name,
                    'description' => $category->description,
                    'productsCount' => $category->published_products_count,
                    'image' => $imagePath
                        ? Storage::disk('public')->url($imagePath)
                        : asset('storefront/assets/images/gurniwaz-velvet-suit.svg'),
                ];
            });

        $catalogue = $this->catalogue($products->take(8));

        return view('storefront.index', [
            'catalogue' => $catalogue,
            'categories' => $categories,
        ]);
    }

    public function shop(): View
    {
        $products = $this->publishedProducts();
        $shopCategories = Category::query()
            ->where('is_active', true)
            ->whereHas('products', fn (Builder $query): Builder => $query->where('status', ProductStatus::Published))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('storefront.shop', [
            'catalogue' => $this->catalogue($products),
            'shopCategories' => $shopCategories,
        ]);
    }

    /** @return Collection<int, Product> */
    private function publishedProducts(): Collection
    {
        return Product::query()
            ->where('status', ProductStatus::Published)
            ->with([
                'category:id,name',
                'images:id,product_id,path,alt_text',
                'variants:id,product_id,size,colour',
            ])
            ->latest('published_at')
            ->get();
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return list<array<string, mixed>>
     */
    private function catalogue(Collection $products): array
    {
        return $products->map(fn (Product $product): array => [
            'id' => (string) $product->getKey(),
            'name' => $product->name,
            'category' => $product->classification->label(),
            'categoryName' => $product->category->name,
            'price' => (float) $product->price,
            'compareAt' => (float) $product->original_price > (float) $product->price
                ? (float) $product->original_price
                : null,
            'badge' => null,
            'badgeType' => null,
            'rating' => null,
            'reviews' => null,
            'image' => $product->images->first()
                ? Storage::disk('public')->url($product->images->first()->path)
                : asset('storefront/assets/images/gurniwaz-velvet-suit.svg'),
            'swatches' => $product->variants->pluck('colour')->unique()->take(5)->map(fn (string $colour): array => [
                'name' => $colour,
                'hex' => $this->colourHex($colour),
            ])->values()->all(),
            'sizes' => $product->variants->pluck('size')->unique()->values()->all(),
            'description' => $product->description ?? '',
            'materials' => '',
            'dimensions' => '',
            'shipping' => '',
            'url' => route('storefront.products.show', ['product' => $product->slug]),
        ])->values()->all();
    }

    private function colourHex(string $colour): string
    {
        $palette = [
            'peacock' => '#277a83',
            'terracotta' => '#b75f43',
            'emerald' => '#14745b',
            'plum' => '#693a70',
            'wine' => '#722f45',
            'maroon' => '#762c3e',
            'navy' => '#263957',
            'sage' => '#8b9b7d',
            'rust' => '#a54e35',
            'cream' => '#e8ddc5',
            'gold' => '#c3a04d',
            'yellow' => '#e0bf46',
            'brown' => '#79533d',
            'black' => '#262326',
            'white' => '#f7f5f1',
            'grey' => '#929294',
            'gray' => '#929294',
            'blue' => '#3d6f9c',
            'green' => '#4d8054',
            'pink' => '#d58a9f',
            'purple' => '#805b9b',
            'red' => '#b43d46',
        ];
        $normalizedColour = mb_strtolower($colour);

        foreach ($palette as $name => $hex) {
            if (str_contains($normalizedColour, $name)) {
                return $hex;
            }
        }

        return '#b9a9a0';
    }
}
