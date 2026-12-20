<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalogue\DeletePendingReviewProduct;
use App\Actions\Catalogue\SaveProduct;
use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductVariant;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $search = $request->string('search')->trim()->toString();
        $status = ProductStatus::tryFrom($request->string('status')->toString());
        $classification = ProductClassification::tryFrom($request->string('classification')->toString());
        $categoryId = $request->integer('category_id');

        $products = Product::query()
            ->with(['category:id,name', 'images', 'variants.inventories'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('name', "%{$search}%")
                        ->orWhereLike('slug', "%{$search}%")
                        ->orWhereHas('variants', function ($query) use ($search): void {
                            $query->whereLike('sku', "%{$search}%")
                                ->orWhereLike('barcode', "%{$search}%");
                        });
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($classification, fn ($query) => $query->where('classification', $classification->value))
            ->when($categoryId > 0, fn ($query) => $query->where('category_id', $categoryId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $catalogueSummary = [
            'products' => Product::query()->count(),
            'published' => Product::query()->where('status', ProductStatus::Published)->count(),
            'drafts' => Product::query()->where('status', ProductStatus::Draft)->count(),
            'pending_review' => Product::query()->where('status', ProductStatus::PendingReview)->count(),
        ];

        return view('admin.catalogue.products.index', [
            'catalogueSummary' => $catalogueSummary,
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => ProductStatus::cases(),
            'bulkStatuses' => ProductStatus::editableCases(),
            'classifications' => ProductClassification::cases(),
            'stores' => Store::query()
                ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('admin.catalogue.products.create', $this->formOptions());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request, SaveProduct $saveProduct): RedirectResponse
    {
        $product = $saveProduct->handle($request->validated(), $request->user(), $request);

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);
        $product->load(['collections:id,name', 'images', 'variants.inventories']);

        return view('admin.catalogue.products.edit', [...$this->formOptions($product), 'product' => $product]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product, SaveProduct $saveProduct): RedirectResponse
    {
        $saveProduct->handle($request->validated(), $request->user(), $request, $product);

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Request $request, Product $product, DeletePendingReviewProduct $deletePendingReviewProduct): RedirectResponse
    {
        Gate::authorize('delete', $product);

        try {
            $deletePendingReviewProduct->handle($product, $request->user(), $request);
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first()
                ?? 'This product cannot be deleted.');
        }

        return redirect()->route('admin.catalogue.index')
            ->with('success', 'Pending Review product removed. Its import and stock audit history has been retained.');
    }

    /** @return array{categories: Collection<int, Category>, collections: Collection<int, ProductCollection>, stores: Collection<int, Store>, classifications: list<ProductClassification>, statuses: list<ProductStatus>, colourOptions: list<string>, sizeOptions: list<string>} */
    private function formOptions(?Product $product = null): array
    {
        $colourOptions = collect(['Black', 'Blue', 'Brown', 'Cream', 'Gold', 'Green', 'Grey', 'Maroon', 'Navy', 'Pink', 'Purple', 'Red', 'White', 'Yellow'])
            ->merge(ProductVariant::query()->distinct()->orderBy('colour')->pluck('colour'))
            ->merge($product?->variants->pluck('colour') ?? [])
            ->filter()
            ->unique(fn (string $colour): string => mb_strtolower($colour))
            ->sort()
            ->values()
            ->all();
        $sizeOptions = collect(['XS', 'S', 'M', 'L', 'XL', 'XXL', 'Free Size'])
            ->merge(ProductVariant::query()->distinct()->orderBy('size')->pluck('size'))
            ->merge($product?->variants->pluck('size') ?? [])
            ->filter()
            ->unique(fn (string $size): string => mb_strtolower($size))
            ->sort()
            ->values()
            ->all();

        return [
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
            'collections' => ProductCollection::query()->orderBy('sort_order')->orderBy('name')->get(),
            'stores' => Store::query()
                ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
                ->where('is_active', true)
                ->orderBy('code')
                ->get(),
            'classifications' => ProductClassification::cases(),
            'statuses' => ProductStatus::editableCases(),
            'colourOptions' => $colourOptions,
            'sizeOptions' => $sizeOptions,
        ];
    }
}
