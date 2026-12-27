<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Services\MediaOptimizer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();
        $categorySummary = [
            'total' => Category::query()->count(),
            'active' => Category::query()->where('is_active', true)->count(),
            'withImages' => Category::query()->whereNotNull('image_path')->count(),
        ];
        $categories = Category::query()
            ->withCount('products')
            ->when($request->boolean('has_image'), fn (Builder $query): Builder => $query->whereNotNull('image_path'))
            ->when($search !== '', fn (Builder $query): Builder => $query->where(fn (Builder $categoryQuery): Builder => $categoryQuery
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('slug', "%{$search}%")))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.catalogue.categories.index', [
            'categories' => $categories,
            'categorySummary' => $categorySummary,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('admin.catalogue.categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCategoryRequest $request, MediaOptimizer $mediaOptimizer): RedirectResponse
    {
        $attributes = $request->validated();
        $imageFile = $request->file('image');
        $imagePath = $imageFile
            ? $mediaOptimizer->storeOptimizedImage($imageFile, 'categories', 'public', (int) config('media.image.max_dimension', 1600))
            : null;

        if ($request->hasFile('image') && ! is_string($imagePath)) {
            throw new RuntimeException('The category image could not be stored.');
        }

        try {
            $category = DB::transaction(function () use ($request, $attributes, $imagePath): Category {
                $categoryAttributes = Arr::except($attributes, ['image', 'remove_image']);
                $categoryAttributes['image_path'] = $imagePath;
                $category = Category::query()->create($categoryAttributes);
                AuditLog::record('catalogue.category.created', $request->user(), $category, newValues: $category->getAttributes(), request: $request);

                return $category;
            });
        } catch (Throwable $exception) {
            if (is_string($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()->route('admin.categories.edit', $category)
            ->with('success', 'Category created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);
        $category->load([
            'products' => fn (HasMany $query): HasMany => $query
                ->with(['images', 'variants.inventories'])
                ->orderBy('name'),
        ]);

        return view('admin.catalogue.categories.edit', ['category' => $category]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category, MediaOptimizer $mediaOptimizer): RedirectResponse
    {
        $attributes = $request->validated();
        $imageFile = $request->file('image');
        $imagePath = $imageFile
            ? $mediaOptimizer->storeOptimizedImage($imageFile, 'categories', 'public', (int) config('media.image.max_dimension', 1600))
            : null;

        if ($request->hasFile('image') && ! is_string($imagePath)) {
            throw new RuntimeException('The category image could not be stored.');
        }

        $oldImagePath = $category->image_path;

        try {
            DB::transaction(function () use ($request, $category, $attributes, $imagePath): void {
                $oldValues = $category->getAttributes();
                $categoryAttributes = Arr::except($attributes, ['image', 'remove_image']);

                if (is_string($imagePath)) {
                    $categoryAttributes['image_path'] = $imagePath;
                } elseif ((bool) ($attributes['remove_image'] ?? false)) {
                    $categoryAttributes['image_path'] = null;
                }

                $category->update($categoryAttributes);
                AuditLog::record('catalogue.category.updated', $request->user(), $category, $oldValues, $category->refresh()->getAttributes(), $request);
            });
        } catch (Throwable $exception) {
            if (is_string($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        if ($oldImagePath !== null && $oldImagePath !== $category->refresh()->image_path) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->route('admin.categories.edit', $category)
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->products()->withTrashed()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'This category cannot be deleted while products use it.');
        }

        DB::transaction(function () use ($request, $category): void {
            $oldValues = $category->getAttributes();
            AuditLog::record('catalogue.category.deleted', $request->user(), $category, $oldValues, request: $request);
            $category->delete();
        });

        if ($category->image_path !== null) {
            Storage::disk('public')->delete($category->image_path);
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category deleted successfully.');
    }
}
