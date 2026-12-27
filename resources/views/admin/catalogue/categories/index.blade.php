@extends('layouts.admin')

@section('title', 'Catalogue Categories')
@section('page-title', 'Categories')
@section('page-subtitle', 'Organize the storefront and choose the images customers see when browsing collections.')

@section('page-actions')
    @can('create', App\Models\Category::class)
        <a href="{{ route('admin.categories.create') }}" class="btn btn-admin-primary">Add category</a>
    @endcan
@endsection

@section('content')
    <nav class="catalogue-section-nav mb-4" aria-label="Catalogue sections">
        <a href="{{ route('admin.products.index') }}">
            <span>PR</span><span><strong>Products</strong><small>Stock and pricing</small></span>
        </a>
        <a href="{{ route('admin.categories.index') }}" class="active" aria-current="page">
            <span>CA</span><span><strong>Categories</strong><small>Shop navigation</small></span>
        </a>
        <a href="{{ route('admin.collections.index') }}">
            <span>CO</span><span><strong>Collections</strong><small>Curated product groups</small></span>
        </a>
    </nav>

    <section class="row g-3 mb-4" aria-label="Category overview">
        <div class="col-12 col-md-4">
            <article class="dashboard-stat-card catalogue-stat-card h-100">
                <div class="dashboard-stat-icon" aria-hidden="true">CA</div>
                <div><span class="dashboard-stat-label">Categories</span><strong class="dashboard-stat-value">{{ number_format($categorySummary['total']) }}</strong><span class="dashboard-stat-detail">Organized for your catalogue</span></div>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="dashboard-stat-card catalogue-stat-card h-100">
                <div class="dashboard-stat-icon dashboard-stat-icon-success" aria-hidden="true">ON</div>
                <div><span class="dashboard-stat-label">Active</span><strong class="dashboard-stat-value">{{ number_format($categorySummary['active']) }}</strong><span class="dashboard-stat-detail">Visible on the storefront</span></div>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="dashboard-stat-card catalogue-stat-card h-100">
                <div class="dashboard-stat-icon dashboard-stat-icon-info" aria-hidden="true">IM</div>
                <div><span class="dashboard-stat-label">With category image</span><strong class="dashboard-stat-value">{{ number_format($categorySummary['withImages']) }}</strong><span class="dashboard-stat-detail">Ready for the home page</span></div>
            </article>
        </div>
    </section>

    <section class="admin-card card catalogue-filter-card mb-4" aria-labelledby="category-filter-heading">
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3">
                <div>
                    <span class="dashboard-section-kicker">Find a category</span>
                    <h2 id="category-filter-heading" class="h5 fw-bold mb-1">Search and filter</h2>
                    <p class="small text-admin-muted mb-0">Check status and image readiness before publishing a category.</p>
                </div>
                <form method="GET" action="{{ route('admin.categories.index') }}" class="category-filter-form">
                    <div class="category-search-field">
                        <label for="search" class="form-label fw-semibold">Search</label>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Category name or slug">
                    </div>
                    <div>
                        <label for="status" class="form-label fw-semibold">Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">All statuses</option>
                            <option value="active" @selected(request('status') === 'active')>Active</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        </select>
                    </div>
                    <label class="category-image-filter form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="has_image" value="1" @checked(request()->boolean('has_image'))>
                        <span class="form-check-label">Has image</span>
                    </label>
                    <div class="d-flex gap-2">
                        <button class="btn btn-admin-primary" type="submit">Apply filters</button>
                        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section class="admin-card card category-list-card" aria-labelledby="category-list-heading">
        <div class="category-list-heading">
            <div>
                <span class="dashboard-section-kicker">Catalogue setup</span>
                <h2 id="category-list-heading" class="h5 fw-bold mb-0">All categories</h2>
            </div>
            <span class="category-result-count">{{ number_format($categories->total()) }} total</span>
        </div>

        <div class="category-card-grid">
            @forelse ($categories as $category)
                <article class="category-admin-card">
                    <div class="category-admin-image-wrap">
                        @if ($category->image_path)
                            <img src="{{ Storage::disk('public')->url($category->image_path) }}" alt="{{ $category->name }} category image" class="category-admin-image" loading="lazy" decoding="async">
                        @else
                            <div class="category-admin-image-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($category->name, 0, 1)) }}</div>
                            <span class="category-image-missing">No image</span>
                        @endif
                        <span @class(['category-status', 'is-active' => $category->is_active, 'is-inactive' => ! $category->is_active])>
                            <i aria-hidden="true"></i>{{ $category->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                    <div class="category-admin-content">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <h3 class="category-admin-name">{{ $category->name }}</h3>
                                <p class="category-admin-slug">/{{ $category->slug }}</p>
                            </div>
                            <span class="category-sort-order">#{{ $category->sort_order }}</span>
                        </div>
                        <div class="category-admin-meta">
                            <span><strong>{{ number_format($category->products_count) }}</strong> products</span>
                            <span>{{ $category->image_path ? 'Home page image set' : 'Fallback image in use' }}</span>
                        </div>
                        <div class="category-admin-actions">
                            <a href="{{ route('admin.catalogue.index', ['category_id' => $category->id]) }}" class="btn btn-sm btn-outline-primary">View products</a>
                            @can('update', $category)
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary">Edit category</a>
                            @endcan
                            @can('delete', $category)
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" @disabled($category->products_count > 0)>Delete</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </article>
            @empty
                <div class="category-empty-state">
                    <span class="category-empty-icon" aria-hidden="true">CA</span>
                    <h3>No categories found</h3>
                    <p>Try changing your filters or create a category to start organizing products.</p>
                    @can('create', App\Models\Category::class)
                        <a href="{{ route('admin.categories.create') }}" class="btn btn-admin-primary">Add category</a>
                    @endcan
                </div>
            @endforelse
        </div>

        @if ($categories->hasPages())
            <div class="card-footer bg-white px-3 px-lg-4 py-3">{{ $categories->links() }}</div>
        @endif
    </section>
@endsection
