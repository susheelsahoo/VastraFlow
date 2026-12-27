@extends('layouts.admin')

@section('title', 'Catalogue')
@section('page-title', 'Catalogue')
@section('page-subtitle', 'Manage products, size and colour variants, pricing, and storefront visibility.')

@section('page-actions')
    @can('create', App\Models\Product::class)
        <a href="{{ route('admin.products.import-form') }}" class="btn btn-outline-secondary">Upload products</a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-admin-primary">Add product</a>
    @endcan
@endsection

@section('content')
    <nav class="catalogue-section-nav mb-4" aria-label="Catalogue sections">
        <a href="{{ route('admin.catalogue.index') }}" class="active" aria-current="page">
            <span aria-hidden="true">PR</span><span><strong>Products</strong><small>Variants and prices</small></span>
        </a>
        @can('viewAny', App\Models\Category::class)
            <a href="{{ route('admin.categories.index') }}">
                <span aria-hidden="true">CT</span><span><strong>Categories</strong><small>Organize products</small></span>
            </a>
        @endcan
        @can('viewAny', App\Models\ProductCollection::class)
            <a href="{{ route('admin.collections.index') }}">
                <span aria-hidden="true">CL</span><span><strong>Collections</strong><small>Curated groupings</small></span>
            </a>
        @endcan
    </nav>

    <section class="row g-3 mb-4" aria-label="Catalogue summary">
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.catalogue.index') }}" class="catalogue-stat-link" aria-label="Show all {{ number_format($catalogueSummary['products']) }} catalogue products">
                <article class="dashboard-stat-card catalogue-stat-card h-100"><div class="dashboard-stat-icon" aria-hidden="true">PR</div><div><span class="dashboard-stat-label">Products</span><strong class="dashboard-stat-value">{{ number_format($catalogueSummary['products']) }}</strong><span class="dashboard-stat-detail">All catalogue products</span></div></article>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.catalogue.index', ['status' => App\Enums\ProductStatus::Published->value]) }}" class="catalogue-stat-link" aria-label="Show {{ number_format($catalogueSummary['published']) }} published products" @if (request('status') === App\Enums\ProductStatus::Published->value) aria-current="page" @endif>
                <article class="dashboard-stat-card catalogue-stat-card h-100"><div class="dashboard-stat-icon dashboard-stat-icon-success" aria-hidden="true">PB</div><div><span class="dashboard-stat-label">Published</span><strong class="dashboard-stat-value">{{ number_format($catalogueSummary['published']) }}</strong><span class="dashboard-stat-detail">Visible in storefront</span></div></article>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.catalogue.index', ['status' => App\Enums\ProductStatus::Draft->value]) }}" class="catalogue-stat-link" aria-label="Show {{ number_format($catalogueSummary['drafts']) }} draft products" @if (request('status') === App\Enums\ProductStatus::Draft->value) aria-current="page" @endif>
                <article class="dashboard-stat-card catalogue-stat-card h-100"><div class="dashboard-stat-icon dashboard-stat-icon-warning" aria-hidden="true">DR</div><div><span class="dashboard-stat-label">Drafts</span><strong class="dashboard-stat-value">{{ number_format($catalogueSummary['drafts']) }}</strong><span class="dashboard-stat-detail">Not yet published</span></div></article>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.catalogue.index', ['status' => App\Enums\ProductStatus::PendingReview->value]) }}" class="catalogue-stat-link" aria-label="Show {{ number_format($catalogueSummary['pending_review']) }} products pending review" @if (request('status') === App\Enums\ProductStatus::PendingReview->value) aria-current="page" @endif>
                <article class="dashboard-stat-card catalogue-stat-card h-100"><div class="dashboard-stat-icon dashboard-stat-icon-info" aria-hidden="true">RV</div><div><span class="dashboard-stat-label">Pending Review</span><strong class="dashboard-stat-value">{{ number_format($catalogueSummary['pending_review']) }}</strong><span class="dashboard-stat-detail">Approve to move to Draft</span></div></article>
            </a>
        </div>
    </section>

    <section class="admin-card card catalogue-filter-card mb-4" aria-labelledby="catalogue-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2 mb-3">
                <div>
                    <span class="dashboard-section-kicker">Product finder</span>
                    <h2 id="catalogue-filter-heading" class="h5 fw-bold mb-1">Search and filter</h2>
                    <p class="small text-admin-muted mb-0">Find products by name, SKU, barcode, category, type, or product status.</p>
                </div>
                @if (request()->hasAny(['search', 'category_id', 'classification', 'status']))
                    <a href="{{ route('admin.catalogue.index') }}" class="inventory-clear-link">Clear all filters</a>
                @endif
            </div>
            <form method="GET" action="{{ route('admin.catalogue.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-xl-4">
                    <label for="search" class="form-label fw-semibold">Product or identifier</label>
                    <div class="inventory-search-field">
                        <span aria-hidden="true"></span>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" maxlength="100" placeholder="Product, SKU, or barcode">
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="category_id" class="form-label fw-semibold">Category</label>
                    <select id="category_id" name="category_id" class="form-select">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="classification" class="form-label fw-semibold">Product type</label>
                    <select id="classification" name="classification" class="form-select">
                        <option value="">All types</option>
                        @foreach ($classifications as $classification)
                            <option value="{{ $classification->value }}" @selected(request('classification') === $classification->value)>{{ $classification->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="status" class="form-label fw-semibold">Product status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach ($bulkStatuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <button class="btn btn-admin-primary w-100" type="submit">Apply filters</button>
                </div>
            </form>
        </div>
    </section>

    <section class="admin-card card catalogue-list-card overflow-hidden" aria-labelledby="catalogue-products-heading">
        <header class="inventory-list-header">
            <div><span class="dashboard-section-kicker">Product catalogue</span><h2 id="catalogue-products-heading" class="h5 fw-bold mb-0">All products</h2></div>
            <div class="inventory-result-count"><strong>{{ number_format($products->total()) }}</strong> {{ str('product')->plural($products->total()) }}</div>
        </header>

        @php
            $selectedProductIds = array_map('intval', is_array(old('product_ids')) ? old('product_ids') : []);
        @endphp
        <form id="catalogue-bulk-status-form" method="POST" action="{{ route('admin.products.bulk-status', request()->query()) }}" class="catalogue-bulk-form" data-product-bulk-form onsubmit="return confirm('Apply this status change to the selected products? Published products will be visible in the storefront.');">
            @csrf
            @method('PATCH')
            <div class="catalogue-bulk-toolbar">
                <div>
                    <label for="bulk_status" class="form-label fw-semibold mb-1">Bulk status</label>
                    <p class="small text-admin-muted mb-0">Select products below. Publish only after you have reviewed them.</p>
                </div>
                <div class="catalogue-bulk-controls">
                    <select id="bulk_status" name="status" class="form-select" required>
                        <option value="">Choose status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-admin-primary">Apply to selected</button>
                </div>
            </div>
            @if ($errors->any())
                <div class="catalogue-bulk-errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
        </form>

        <div class="table-responsive catalogue-table-wrap">
            <table class="table catalogue-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="catalogue-selection-column"><input type="checkbox" class="form-check-input" data-product-select-all form="catalogue-bulk-status-form" aria-label="Select all products on this page"></th>
                        <th scope="col">Product</th>
                        <th scope="col">Category & type</th>
                        <th scope="col">Variants</th>
                        <th scope="col">Store stock</th>
                        <th scope="col">Price</th>
                        <th scope="col">Visibility &amp; actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $primaryImage = $product->images->first();
                            $productInventories = $product->variants->flatMap(fn ($variant) => $variant->inventories);
                        @endphp
                        <tr>
                            <td class="catalogue-selection-column"><input type="checkbox" class="form-check-input" name="product_ids[]" value="{{ $product->id }}" @checked(in_array($product->id, $selectedProductIds, true)) @disabled($product->status === App\Enums\ProductStatus::PendingReview) data-product-select form="catalogue-bulk-status-form" aria-label="Select {{ $product->name }}"></td>
                            <td>
                                <div class="catalogue-product-cell">
                                    @if ($primaryImage)
                                        <img src="{{ Storage::disk('public')->url($primaryImage->path) }}" alt="{{ $primaryImage->alt_text ?: $product->name }}" class="catalogue-product-image" loading="lazy" decoding="async">
                                    @else
                                        <span class="catalogue-product-image catalogue-product-image-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                                    @endif
                                    <div class="catalogue-product-copy">
                                        @if ($product->status === App\Enums\ProductStatus::PendingReview)
                                            <span class="catalogue-product-name-link">{{ $product->name }}</span>
                                        @else
                                            <a href="{{ route('admin.products.preview', $product) }}" class="catalogue-product-name-link" target="_blank" rel="noopener" aria-label="Preview {{ $product->name }} in storefront">
                                                {{ $product->name }}
                                            </a>
                                        @endif
                                        <span class="catalogue-product-identifier"><strong>SKU:</strong> {{ $product->variants->pluck('sku')->filter()->join(', ') ?: '—' }}</span>
                                        <span class="catalogue-product-identifier"><strong>Barcode:</strong> {{ $product->variants->pluck('barcode')->filter()->join(', ') ?: '—' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong class="catalogue-category-name">{{ $product->category->name }}</strong>
                                <span class="catalogue-type-label">{{ $product->classification->label() }}</span>
                            </td>
                            <td>
                                <div class="catalogue-variant-summary">
                                    <strong>{{ $product->variants->count() }}</strong>
                                    <span>{{ str('variant')->plural($product->variants->count()) }}</span>
                                </div>
                                @if ($product->variants->isNotEmpty())
                                    <div class="catalogue-variant-chips">
                                        @foreach ($product->variants->take(2) as $variant)
                                            <span>{{ $variant->colour }} / {{ $variant->size }}</span>
                                        @endforeach
                                        @if ($product->variants->count() > 2)
                                            <span>+{{ $product->variants->count() - 2 }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="catalogue-store-stock">
                                    @foreach ($stores as $store)
                                        @php
                                            $storeInventories = $productInventories->where('store_id', $store->id);
                                            $storeAvailableQuantity = $storeInventories->sum(fn ($inventory) => $inventory->availableQuantity());
                                            $storeReservedQuantity = $storeInventories->sum('quantity_reserved');
                                        @endphp
                                        <div class="catalogue-store-stock-item">
                                            <strong class="catalogue-store-stock-name">{{ $store->name }}</strong>
                                            <div class="catalogue-store-stock-details">
                                                <strong class="catalogue-stock-available">{{ number_format($storeAvailableQuantity) }} <small>avail.</small></strong>
                                                <span class="catalogue-stock-reserved">{{ number_format($storeReservedQuantity) }} reserved</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                @if ((float) $product->original_price > (float) $product->price)
                                    <span class="catalogue-original-price">₹{{ number_format((float) $product->original_price, 2) }}</span>
                                @endif
                                <strong class="catalogue-price">₹{{ number_format((float) $product->price, 2) }}</strong>
                                <span class="catalogue-price-tax">Selling price · GST inclusive</span>
                            </td>
                            <td>
                                <div class="catalogue-management-cell">
                                    <span @class(['catalogue-status', 'is-published' => $product->status === App\Enums\ProductStatus::Published, 'is-draft' => $product->status === App\Enums\ProductStatus::Draft, 'is-pending-review' => $product->status === App\Enums\ProductStatus::PendingReview])>
                                        <i></i>{{ $product->status->label() }}
                                    </span>
                                    <div class="catalogue-row-actions">
                                        @if ($product->status === App\Enums\ProductStatus::PendingReview)
                                            <a href="{{ route('admin.products.import-batches.show', $product->product_import_batch_id) }}#product-{{ $product->id }}" class="catalogue-action-button" aria-label="Review {{ $product->name }} import">Review</a>
                                        @endif
                                        @if ($product->status !== App\Enums\ProductStatus::PendingReview && $product->variants->contains(fn ($variant) => $variant->is_active))
                                            <a href="{{ route('admin.products.labels', $product) }}" class="catalogue-action-button" aria-label="Print barcode labels for {{ $product->name }}">Labels</a>
                                        @endif
                                        @can('update', $product)
                                            <a href="{{ route('admin.products.edit', $product) }}" class="catalogue-action-button" aria-label="Edit {{ $product->name }}">Edit</a>
                                        @endcan
                                        @can('delete', $product)
                                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Remove this Pending Review product? Draft and Published products cannot be deleted.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="catalogue-action-button catalogue-delete-button" aria-label="Remove {{ $product->name }}">Remove</button>
                                            </form>
                                        @endcan
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="inventory-empty-state">
                                    <span aria-hidden="true">PR</span>
                                    <strong>No products found</strong>
                                    <p>Try changing your search or filters to find a product.</p>
                                    @can('create', App\Models\Product::class)
                                        <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-admin-primary">Add your first product</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <footer class="admin-pagination">{{ $products->onEachSide(1)->links() }}</footer>
        @endif
    </section>
@endsection
