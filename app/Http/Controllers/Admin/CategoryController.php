<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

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
        $categories = Category::query()
            ->withCount('products')
            ->when($search !== '', fn ($query) => $query->whereLike('name', "%{$search}%"))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.catalogue.categories.index', ['categories' => $categories]);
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
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = DB::transaction(function () use ($request): Category {
            $category = Category::query()->create($request->validated());
            AuditLog::record('catalogue.category.created', $request->user(), $category, newValues: $category->getAttributes(), request: $request);

            return $category;
        });

        return redirect()->route('admin.categories.edit', $category)
            ->with('success', 'Category created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.catalogue.categories.edit', ['category' => $category]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        DB::transaction(function () use ($request, $category): void {
            $oldValues = $category->getAttributes();
            $category->update($request->validated());
            AuditLog::record('catalogue.category.updated', $request->user(), $category, $oldValues, $category->refresh()->getAttributes(), $request);
        });

        return redirect()->route('admin.categories.edit', $category)
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->products()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'This category cannot be deleted while products use it.');
        }

        DB::transaction(function () use ($request, $category): void {
            $oldValues = $category->getAttributes();
            AuditLog::record('catalogue.category.deleted', $request->user(), $category, $oldValues, request: $request);
            $category->delete();
        });

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category deleted successfully.');
    }
}
