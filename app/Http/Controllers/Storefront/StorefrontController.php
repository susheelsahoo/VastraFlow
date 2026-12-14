<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Store;
use App\Models\WebsiteSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class StorefrontController extends Controller
{
    public function __invoke(): View
    {
        $products = $this->publishedProducts();

        return view('storefront.index', [
            'catalogue' => $this->catalogue($products->take(8)),
            'categories' => $this->categoryCards($products),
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

    public function stitchedUnstitched(): View
    {
        $products = $this->publishedProducts();

        return view('storefront.stitched-unstitched', [
            'catalogue' => $this->catalogue($products),
            'stitchedCount' => $products->where('classification', ProductClassification::Stitched)->count(),
            'unstitchedCount' => $products->where('classification', ProductClassification::Unstitched)->count(),
        ]);
    }

    public function collections(): View
    {
        return $this->collectionsView(null);
    }

    public function categoryCollections(Category $category): View
    {
        abort_unless($category->is_active, 404);

        return $this->collectionsView($category->name);
    }

    private function collectionsView(?string $category): View
    {
        $products = $this->publishedProducts();
        $collections = ProductCollection::query()
            ->where('is_active', true)
            ->withCount(['products as published_products_count' => fn (Builder $query): Builder => $query
                ->where('status', ProductStatus::Published)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('storefront.collections', [
            'catalogue' => $this->catalogue($products),
            'categories' => $this->categoryCards($products),
            'collections' => $collections,
            'selectedCategory' => $category,
        ]);
    }

    public function contact(): View
    {
        $websiteSetting = WebsiteSetting::query()->first();
        $stores = Store::query()
            ->where('is_active', true)
            ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
            ->orderBy('code')
            ->get();

        return view('storefront.contact', [
            'websiteSetting' => $websiteSetting,
            'stores' => $stores,
        ]);
    }

    public function catalogueJson(): JsonResponse
    {
        $products = $this->publishedProducts();

        return response()->json([
            'products' => $this->catalogue($products),
            'categories' => $this->categoryCards($products),
        ]);
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return list<array{name: string, slug: string, description: string|null, productsCount: int, image: string}>
     */
    private function categoryCards(Collection $products): array
    {
        return Category::query()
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
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'productsCount' => $category->published_products_count,
                    'image' => $imagePath
                        ? Storage::disk('public')->url($imagePath)
                        : asset('ecommerce/assets/images/velvet-cutwork-plazo-wine.jpeg'),
                ];
            })
            ->values()
            ->all();
    }

    /** @return Collection<int, Product> */
    private function publishedProducts(): Collection
    {
        return Product::query()
            ->where('status', ProductStatus::Published)
            ->whereHas('category', fn (Builder $query): Builder => $query->where('is_active', true))
            ->with([
                'category:id,name',
                'collections:id,name',
                'images:id,product_id,path,alt_text',
                'variants' => fn ($query) => $query->where('is_active', true)
                    ->select('id', 'product_id', 'size', 'colour', 'is_active'),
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
        return $products->map(function (Product $product): array {
            $gallery = $product->images
                ->map(fn ($image): string => Storage::disk('public')->url($image->path))
                ->values()
                ->all();
            $primaryImage = $gallery[0] ?? asset('ecommerce/assets/images/velvet-cutwork-plazo-wine.jpeg');

            return [
                'id' => (string) $product->getKey(),
                'slug' => $product->slug,
                'name' => $product->name,
                'category' => $product->classification->label(),
                'categoryName' => $product->category->name,
                'collections' => $product->collections->pluck('name')->values()->all(),
                'price' => (float) $product->price,
                'compareAt' => (float) $product->original_price > (float) $product->price
                    ? (float) $product->original_price
                    : null,
                'badge' => null,
                'badgeType' => null,
                'rating' => null,
                'reviews' => null,
                'image' => $primaryImage,
                'gallery' => $gallery !== [] ? $gallery : [$primaryImage],
                'swatches' => $product->variants->pluck('colour')->unique()->take(5)->map(fn (string $colour): array => [
                    'name' => $colour,
                    'hex' => $this->colourHex($colour),
                ])->values()->all(),
                'sizes' => $product->variants->pluck('size')->unique()->values()->all(),
                'variants' => $product->variants->map(fn ($variant): array => [
                    'id' => $variant->getKey(),
                    'colour' => $variant->colour,
                    'size' => $variant->size,
                ])->values()->all(),
                'description' => $product->description ?? '',
                'materials' => '',
                'dimensions' => '',
                'shipping' => '',
                'url' => route('storefront.products.show', ['product' => $product->slug]),
            ];
        })->values()->all();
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
            'olive' => '#636b50',
            'rust' => '#a54e35',
            'camel' => '#b3916c',
            'beige' => '#c8b79b',
            'cream' => '#e8ddc5',
            'gold' => '#c3a04d',
            'mustard' => '#d6a328',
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
