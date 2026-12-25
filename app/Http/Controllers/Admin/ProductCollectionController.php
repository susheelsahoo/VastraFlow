<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductCollectionRequest;
use App\Http\Requests\Admin\UpdateProductCollectionRequest;
use App\Models\AuditLog;
use App\Models\ProductCollection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProductCollectionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProductCollection::class);

        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();
        $collectionSummary = [
            'total' => ProductCollection::query()->count(),
            'active' => ProductCollection::query()->where('is_active', true)->count(),
            'newArrivals' => ProductCollection::query()->where('is_new_arrival', true)->count(),
        ];
        $collections = ProductCollection::query()
            ->withCount('products')
            ->when($search !== '', fn ($query) => $query->where(fn ($collectionQuery) => $collectionQuery
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('slug', "%{$search}%")))
            ->when($request->boolean('new_arrivals'), fn ($query) => $query->where('is_new_arrival', true))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.catalogue.collections.index', [
            'collections' => $collections,
            'collectionSummary' => $collectionSummary,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        Gate::authorize('create', ProductCollection::class);

        return view('admin.catalogue.collections.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductCollectionRequest $request): RedirectResponse
    {
        $collection = DB::transaction(function () use ($request): ProductCollection {
            $collection = ProductCollection::query()->create($request->validated());
            AuditLog::record('catalogue.collection.created', $request->user(), $collection, newValues: $collection->getAttributes(), request: $request);

            return $collection;
        });

        return redirect()->route('admin.collections.edit', $collection)
            ->with('success', 'Collection created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ProductCollection $collection): View
    {
        Gate::authorize('update', $collection);

        return view('admin.catalogue.collections.edit', ['collection' => $collection]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductCollectionRequest $request, ProductCollection $collection): RedirectResponse
    {
        DB::transaction(function () use ($request, $collection): void {
            $oldValues = $collection->getAttributes();
            $collection->update($request->validated());
            AuditLog::record('catalogue.collection.updated', $request->user(), $collection, $oldValues, $collection->refresh()->getAttributes(), $request);
        });

        return redirect()->route('admin.collections.edit', $collection)
            ->with('success', 'Collection updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, ProductCollection $collection): RedirectResponse
    {
        Gate::authorize('delete', $collection);

        DB::transaction(function () use ($request, $collection): void {
            $oldValues = $collection->getAttributes();
            AuditLog::record('catalogue.collection.deleted', $request->user(), $collection, $oldValues, request: $request);
            $collection->delete();
        });

        return redirect()->route('admin.collections.index')
            ->with('success', 'Collection deleted successfully.');
    }
}
