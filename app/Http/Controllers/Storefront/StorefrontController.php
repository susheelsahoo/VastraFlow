<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Enums\SaleStatus;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function legacyProduct(Request $request): View|RedirectResponse
    {
        $identifier = trim((string) $request->query('id', ''));

        if ($identifier !== '') {
            $product = Product::query()
                ->where('status', ProductStatus::Published)
                ->whereHas('category', fn (Builder $query): Builder => $query->where('is_active', true))
                ->when(
                    ctype_digit($identifier),
                    fn (Builder $query): Builder => $query->whereKey((int) $identifier),
                    fn (Builder $query): Builder => $query->where('slug', $identifier),
                )
                ->first();

            if ($product !== null) {
                return redirect()->route('storefront.products.show', ['slug' => $product->slug]);
            }
        }

        return view('storefront.product', [
            'catalogue' => $this->catalogue($this->publishedProducts()),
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

    public function collections(Request $request): View
    {
        $requestedFilter = trim((string) ($request->query('collection') ?? $request->query('category') ?? ''));

        if ($requestedFilter !== '') {
            $collection = ProductCollection::query()
                ->where('is_active', true)
                ->where(fn (Builder $query): Builder => $query
                    ->where('name', $requestedFilter)
                    ->orWhere('slug', $requestedFilter))
                ->first();

            if ($collection) {
                return $this->collectionsView(category: null, selectedCollection: $collection);
            }

            $category = Category::query()
                ->where('is_active', true)
                ->where(fn (Builder $query): Builder => $query
                    ->where('name', $requestedFilter)
                    ->orWhere('slug', $requestedFilter))
                ->first();

            if ($category) {
                return $this->collectionsView(category: $category->name);
            }
        }

        return $this->collectionsView(null);
    }

    public function showCollection(ProductCollection $collection): View
    {
        abort_unless($collection->is_active, 404);

        return $this->collectionsView(category: null, selectedCollection: $collection);
    }

    public function categoryCollections(Category $category): View
    {
        abort_unless($category->is_active, 404);

        return $this->collectionsView($category->name);
    }

    public function categoryProducts(Category $category): View
    {
        abort_unless($category->is_active, 404);

        return $this->collectionsView($category->name);
    }

    private function collectionsView(?string $category, ?ProductCollection $selectedCollection = null): View
    {
        $products = $this->publishedProducts();
        $collections = ProductCollection::query()
            ->where('is_active', true)
            ->withCount(['products as published_products_count' => fn (Builder $query): Builder => $query
                ->where('status', ProductStatus::Published)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $allCategories = $this->categoryCards($products);
        $visibleCategories = $allCategories;
        $collectionCategoryNames = [];

        if ($selectedCollection !== null) {
            $productCategorySlugs = $products
                ->filter(fn (Product $product): bool => $product->collections->contains('id', $selectedCollection->getKey()))
                ->map(fn (Product $product): ?string => $product->category?->slug)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $mappedSlugs = array_values(array_unique(array_merge(
                $this->collectionCategorySlugs($selectedCollection->slug),
                $productCategorySlugs,
            )));

            if ($mappedSlugs !== []) {
                $visibleCategories = array_values(array_filter(
                    $allCategories,
                    fn (array $item): bool => in_array($item['slug'], $mappedSlugs, true),
                ));
            } else {
                $visibleCategories = array_values(array_filter(
                    $allCategories,
                    fn (array $item): bool => $item['productsCount'] > 0,
                ));
            }

            $collectionCategoryNames = array_column($visibleCategories, 'name');
        }

        $collectionCategoryNamesByName = $collections
            ->mapWithKeys(function (ProductCollection $collection) use ($products, $allCategories): array {
                $productCategorySlugs = $products
                    ->filter(fn (Product $product): bool => $product->collections->contains('id', $collection->getKey()))
                    ->map(fn (Product $product): ?string => $product->category?->slug)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $mappedSlugs = array_values(array_unique(array_merge(
                    $this->collectionCategorySlugs($collection->slug),
                    $productCategorySlugs,
                )));

                $names = array_values(array_map(
                    fn (array $item): string => $item['name'],
                    array_filter(
                        $allCategories,
                        fn (array $item): bool => in_array($item['slug'], $mappedSlugs, true),
                    ),
                ));

                return [$collection->name => $names];
            })
            ->all();

        return view('storefront.collections', [
            'catalogue' => $this->catalogue($products),
            'categories' => $visibleCategories,
            'allCategories' => $allCategories,
            'collections' => $collections,
            'selectedCategory' => $category,
            'selectedCollection' => $selectedCollection,
            'collectionCategoryNames' => $collectionCategoryNames,
            'collectionCategoryNamesByName' => $collectionCategoryNamesByName,
        ]);
    }

    /** @return list<string> */
    private function collectionCategorySlugs(string $collectionSlug): array
    {
        return match ($collectionSlug) {
            'womens-collection' => [
                'kurtis',
                'tops',
                'co-ord-sets',
                'gowns',
                'bottom-wear',
                'anarkali-gown-sets',
                'indo-western-fusion',
                'winter-knitwear-hoodies',
            ],
            'punjabi-suits' => [
                'patiala-suits',
                'punjabi-salwar-suits',
                'straight-suits',
                'palazzo-suits',
                'anarkali-suits',
                'ready-to-wear-suits',
                'unstitched-suits',
                'stitched-suitssss',
                'winter-suits',
            ],
            'party-wear-collection' => [
                'heavy-party-wear-suits',
                'designer-suits',
                'embroidered-suits',
                'sequence-work-suits',
                'festive-wear',
            ],
            'cotton-suits' => [
                'printed-cotton-suits',
                'plain-cotton-suits',
                'cambric-cotton-suits',
                'summer-collection',
            ],
            'phulkari-collection' => [
                'phulkari-suits',
                'phulkari-dupattas',
                'phulkari-stoles',
                'punjabi-traditional-wear',
            ],
            'georgette-collection' => [
                'georgette-suits',
                'printed-georgette-suits',
                'embroidered-georgette-suits',
            ],
            'wedding-collection' => [
                'bridal-suits',
                'heavy-garara-suits',
                'sharara-suits',
                'engagement-wear',
                'wedding-guest-wear',
                'heavy-party-wear-suits',
                'festive-wear',
                'anarkali-gown-sets',
            ],
            'dupatta-collection' => [
                'cotton-dupattas',
                'chiffon-dupattas',
                'georgette-dupattas',
                'embroidered-dupattas',
            ],
            'dress-materials' => [
                'cotton-dress-materials',
                'printed-dress-materials',
                'embroidered-dress-materials',
                'unstitched-dress-materials',
            ],
            'jewellery-accessories' => [
                'necklaces',
                'earrings',
                'bangles',
                'punjabi-paranda',
                'hair-accessories',
            ],
            default => [],
        };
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

    public function privacyPolicy(): View
    {
        return $this->renderPolicyPage(
            title: 'Privacy Policy',
            eyebrow: 'Gurniwaz.in · Last updated: 19 December 2026',
            intro: 'Policies and procedures on the collection, use, and disclosure of your information when using Gurniwaz.in.',
            sections: [],
            partial: 'storefront.partials.privacy-policy-content',
            tocPartial: 'storefront.partials.privacy-policy-toc',
        );
    }

    public function terms(): View
    {
        $websiteSetting = WebsiteSetting::query()->first();
        $contactEmail = $websiteSetting?->contact_email ?: 'info@gurniwaz.in';

        return $this->renderPolicyPage(
            title: 'Terms & Conditions',
            eyebrow: 'Boutique Terms of Service',
            intro: 'Guidelines governing browsing, pricing, custom tailoring, and orders with Gurniwaz Boutique.',
            sections: [
                [
                    'heading' => 'Pricing & GST',
                    'body' => 'All product prices are listed in Indian Rupees (INR) and are inclusive of applicable GST unless expressly stated otherwise. Shipping charges, if applicable, are shown clearly before order confirmation.',
                ],
                [
                    'heading' => 'Handcrafted garments & colours',
                    'body' => 'Because many ensembles feature hand-embroidered zari, gotta-patti, or artisanal weaves, minor variations in motif placement and screen-to-fabric shade are natural characteristics of handcrafted couture.',
                ],
                [
                    'heading' => 'Availability & cancellations',
                    'body' => 'Order acceptance is subject to stock availability across our boutiques. Please contact our client care team promptly for any order modification requests prior to dispatch.',
                ],
                [
                    'heading' => 'Contact Us',
                    'body' => 'If you have any questions regarding these Terms & Conditions or your order, please reach out to our client care team:',
                    'email' => $contactEmail,
                ],
            ],
        );
    }

    public function returnPolicy(): View
    {
        return $this->renderPolicyPage(
            title: 'Return and Refund Policy',
            eyebrow: 'Gurniwaz · Last updated: December 19, 2026',
            intro: 'Thank you for shopping at Gurniwaz. Review our 7-day order cancellation, return conditions, refund timeline, and return delivery terms.',
            sections: [],
            partial: 'storefront.partials.return-policy-content',
            tocPartial: 'storefront.partials.return-policy-toc',
        );
    }

    /**
     * @param  list<array{heading: string, body: string}>  $sections
     */
    private function renderPolicyPage(
        string $title,
        string $eyebrow,
        string $intro,
        array $sections,
        ?string $partial = null,
        ?string $tocPartial = null,
    ): View {
        $websiteSetting = WebsiteSetting::query()->first();

        return view('storefront.policy', [
            'policyTitle' => $title,
            'policyEyebrow' => $eyebrow,
            'policyIntro' => $intro,
            'policySections' => $sections,
            'policyPartial' => $partial,
            'policyTocPartial' => $tocPartial,
            'contactEmail' => $websiteSetting?->contact_email ?: 'info@gurniwaz.in',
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
                        : asset('ecommerce/assets/images/velvet-cutwork-plazo-wine.webp'),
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
                'category:id,name,slug',
                'collections:id,name',
                'images:id,product_id,path,alt_text',
                'variants' => fn ($query) => $query->where('is_active', true)
                    ->select('id', 'product_id', 'size', 'colour', 'is_active')
                    ->with(['inventories' => fn ($inventoryQuery) => $inventoryQuery
                        ->whereHas('store', fn ($storeQuery) => $storeQuery->where('is_active', true))]),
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
        $salesCountByProduct = [];
        $productIds = $products->modelKeys();

        if ($productIds !== []) {
            $onlineSales = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereNotNull('orders.completed_at')
                ->whereIn('order_items.product_id', $productIds)
                ->selectRaw('order_items.product_id, SUM(order_items.quantity) as units_sold')
                ->groupBy('order_items.product_id')
                ->pluck('units_sold', 'product_id');

            $pointOfSaleSales = DB::table('sale_items')
                ->join('product_variants', 'product_variants.id', '=', 'sale_items.product_variant_id')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->where('sales.status', SaleStatus::Completed->value)
                ->whereIn('product_variants.product_id', $productIds)
                ->selectRaw('product_variants.product_id, SUM(sale_items.quantity) as units_sold')
                ->groupBy('product_variants.product_id')
                ->pluck('units_sold', 'product_id');

            foreach ($onlineSales as $productId => $unitsSold) {
                $salesCountByProduct[$productId] = (int) $unitsSold;
            }

            foreach ($pointOfSaleSales as $productId => $unitsSold) {
                $salesCountByProduct[$productId] = ($salesCountByProduct[$productId] ?? 0) + (int) $unitsSold;
            }
        }

        return $products->values()->map(function (Product $product, int $index) use ($salesCountByProduct): array {
            $gallery = $product->images
                ->map(fn ($image): string => Storage::disk('public')->url($image->path))
                ->values()
                ->all();
            $primaryImage = $gallery[0] ?? asset('ecommerce/assets/images/velvet-cutwork-plazo-wine.webp');

            return [
                'id' => (string) $product->getKey(),
                'slug' => $product->slug,
                'name' => $product->name,
                'category' => $product->classification->label(),
                'categoryName' => $product->category->name,
                'collections' => $product->collections->pluck('name')->values()->all(),
                'price' => (float) $product->price,
                'featuredOrder' => $index,
                'publishedAt' => $product->published_at?->timestamp ?? $product->created_at?->timestamp ?? 0,
                'salesCount' => $salesCountByProduct[$product->getKey()] ?? 0,
                'compareAt' => (float) $product->original_price > (float) $product->price
                    ? (float) $product->original_price
                    : null,
                'badge' => null,
                'badgeType' => null,
                'rating' => null,
                'reviews' => null,
                'image' => $primaryImage,
                'gallery' => $gallery !== [] ? $gallery : [$primaryImage],
                'video' => $product->videoUrl(),
                'swatches' => $product->variants->pluck('colour')->unique()->take(5)->map(fn (string $colour): array => [
                    'name' => $colour,
                    'hex' => $this->colourHex($colour),
                ])->values()->all(),
                'sizes' => $product->variants->pluck('size')->unique()->values()->all(),
                'variants' => $product->variants->map(fn ($variant): array => [
                    'id' => $variant->getKey(),
                    'colour' => $variant->colour,
                    'size' => $variant->size,
                    'availableQuantity' => $variant->inventories->max(fn ($inventory): int => $inventory->availableQuantity()) ?? 0,
                ])->values()->all(),
                'description' => $product->description ?? '',
                'materials' => '',
                'dimensions' => '',
                'shipping' => '',
                'url' => route('storefront.products.show', ['slug' => $product->slug]),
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
