@extends('layouts.admin')

@section('title', 'Product Collections')
@section('page-title', 'Collections')
@section('page-subtitle', 'Curate seasonal, promotional, and new-arrival product groups.')

@section('page-actions')
    @can('create', App\Models\ProductCollection::class)
        <a href="{{ route('admin.collections.create') }}" class="btn btn-admin-primary">Add collection</a>
    @endcan
@endsection

@section('content')
    <nav class="catalogue-section-nav mb-4" aria-label="Catalogue sections">
        <a href="{{ route('admin.products.index') }}">
            <span>PR</span><span><strong>Products</strong><small>Stock and pricing</small></span>
        </a>
        <a href="{{ route('admin.categories.index') }}">
            <span>CA</span><span><strong>Categories</strong><small>Shop navigation</small></span>
        </a>
        <a href="{{ route('admin.collections.index') }}" class="active" aria-current="page">
            <span>CO</span><span><strong>Collections</strong><small>Curated product groups</small></span>
        </a>
    </nav>

    <section class="row g-3 mb-4" aria-label="Collection overview">
        <div class="col-12 col-md-4">
            <article class="dashboard-stat-card catalogue-stat-card h-100">
                <div class="dashboard-stat-icon" aria-hidden="true">CO</div>
                <div><span class="dashboard-stat-label">Collections</span><strong class="dashboard-stat-value">{{ number_format($collectionSummary['total']) }}</strong><span class="dashboard-stat-detail">Curated product groups</span></div>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="dashboard-stat-card catalogue-stat-card h-100">
                <div class="dashboard-stat-icon dashboard-stat-icon-success" aria-hidden="true">ON</div>
                <div><span class="dashboard-stat-label">Active</span><strong class="dashboard-stat-value">{{ number_format($collectionSummary['active']) }}</strong><span class="dashboard-stat-detail">Available on the storefront</span></div>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="dashboard-stat-card catalogue-stat-card h-100">
                <div class="dashboard-stat-icon dashboard-stat-icon-info" aria-hidden="true">NA</div>
                <div><span class="dashboard-stat-label">New arrivals</span><strong class="dashboard-stat-value">{{ number_format($collectionSummary['newArrivals']) }}</strong><span class="dashboard-stat-detail">Marked for new-arrival merchandising</span></div>
            </article>
        </div>
    </section>

    <section class="admin-card card catalogue-filter-card mb-4" aria-labelledby="collection-filter-heading">
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3">
                <div>
                    <span class="dashboard-section-kicker">Find a collection</span>
                    <h2 id="collection-filter-heading" class="h5 fw-bold mb-1">Search and filter</h2>
                    <p class="small text-admin-muted mb-0">Review collection status and merchandising settings.</p>
                </div>
                <form method="GET" action="{{ route('admin.collections.index') }}" class="collection-filter-form">
                    <div class="collection-search-field">
                        <label for="search" class="form-label fw-semibold">Search</label>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Collection name or slug">
                    </div>
                    <div>
                        <label for="status" class="form-label fw-semibold">Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">All statuses</option>
                            <option value="active" @selected(request('status') === 'active')>Active</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        </select>
                    </div>
                    <label class="collection-new-arrival-filter form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="new_arrivals" value="1" @checked(request()->boolean('new_arrivals'))>
                        <span class="form-check-label">New arrivals</span>
                    </label>
                    <div class="d-flex gap-2">
                        <button class="btn btn-admin-primary" type="submit">Apply filters</button>
                        <a href="{{ route('admin.collections.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section class="admin-card card category-list-card" aria-labelledby="collection-list-heading">
        <div class="category-list-heading">
            <div>
                <span class="dashboard-section-kicker">Catalogue merchandising</span>
                <h2 id="collection-list-heading" class="h5 fw-bold mb-0">All collections</h2>
            </div>
            <span class="category-result-count">{{ number_format($collections->total()) }} total</span>
        </div>

        <div class="category-card-grid">
            @forelse ($collections as $collection)
                <article class="category-admin-card collection-admin-card">
                    <div class="category-admin-image-wrap collection-admin-image-wrap">
                        <div class="category-admin-image-placeholder collection-admin-art" aria-hidden="true">
                            <span>{{ mb_strtoupper(mb_substr($collection->name, 0, 2)) }}</span>
                        </div>
                        <span @class(['category-status', 'is-active' => $collection->is_active, 'is-inactive' => ! $collection->is_active])>
                            <i aria-hidden="true"></i>{{ $collection->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        @if ($collection->is_new_arrival)
                            <span class="collection-arrival-badge">New arrivals</span>
                        @endif
                    </div>
                    <div class="category-admin-content">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <h3 class="category-admin-name">{{ $collection->name }}</h3>
                                <p class="category-admin-slug">/{{ $collection->slug }}</p>
                            </div>
                            <span class="category-sort-order">#{{ $collection->sort_order }}</span>
                        </div>
                        @if (filled($collection->description))
                            <p class="collection-admin-description">{{ Illuminate\Support\Str::limit($collection->description, 110) }}</p>
                        @endif
                        <div class="category-admin-meta">
                            <span><strong>{{ number_format($collection->products_count) }}</strong> {{ str('product')->plural($collection->products_count) }}</span>
                            <span>{{ $collection->is_new_arrival ? 'New-arrival merchandising' : 'Standard collection' }}</span>
                        </div>
                        <div class="category-admin-actions">
                            @if ($collection->is_active)
                                <a href="{{ route('storefront.collection', $collection) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">View storefront</a>
                            @endif
                            @can('update', $collection)
                                <a href="{{ route('admin.collections.edit', $collection) }}" class="btn btn-sm btn-outline-secondary">Edit collection</a>
                            @endcan
                            @can('delete', $collection)
                                <form method="POST" action="{{ route('admin.collections.destroy', $collection) }}" onsubmit="return confirm('Delete this collection? Products will remain in the catalogue.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </article>
            @empty
                <div class="category-empty-state">
                    <span class="category-empty-icon" aria-hidden="true">CO</span>
                    <h3>No collections found</h3>
                    <p>Try changing your filters or create a collection to group products for the storefront.</p>
                    @can('create', App\Models\ProductCollection::class)
                        <a href="{{ route('admin.collections.create') }}" class="btn btn-admin-primary">Add collection</a>
                    @endcan
                </div>
            @endforelse
        </div>

        @if ($collections->hasPages())
            <div class="card-footer bg-white px-3 px-lg-4 py-3">{{ $collections->links() }}</div>
        @endif
    </section>
@endsection
