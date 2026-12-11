@extends('layouts.admin')

@section('title', 'Products')
@section('page-title', 'Products')
@section('page-subtitle', 'Manage catalogue content, pricing, classification, publication, and images.')

@section('page-actions')
    @can('create', App\Models\Product::class)
        <a href="{{ route('admin.products.create') }}" class="btn btn-admin-primary">Add product</a>
    @endcan
@endsection

@section('content')

    <div class="alert alert-info border-0" role="status">
        Each size and colour variant has its own globally unique SKU and barcode. Quantities remain separate for Store 1 and Store 2.
    </div>

    <div class="admin-card card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.products.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label fw-semibold">Search</label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Product, SKU, or barcode">
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="category_id" class="form-label fw-semibold">Category</label>
                    <select id="category_id" name="category_id" class="form-select">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="classification" class="form-label fw-semibold">Classification</label>
                    <select id="classification" name="classification" class="form-select">
                        <option value="">All types</option>
                        @foreach ($classifications as $classification)
                            <option value="{{ $classification->value }}" @selected(request('classification') === $classification->value)>{{ $classification->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="status" class="form-label fw-semibold">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2 d-flex gap-2">
                    <button class="btn btn-admin-primary flex-grow-1" type="submit">Filter</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Product</th>
                        <th scope="col">Category</th>
                        <th scope="col">Classification</th>
                        <th scope="col">Variants</th>
                        <th scope="col">Quantity</th>
                        <th scope="col">Price</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php($primaryImage = $product->images->first())
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    @if ($primaryImage)
                                        <img src="{{ Storage::disk('public')->url($primaryImage->path) }}" alt="{{ $primaryImage->alt_text ?: $product->name }}" class="catalogue-thumb">
                                    @else
                                        <span class="catalogue-thumb catalogue-thumb-placeholder" aria-hidden="true">IMG</span>
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $product->name }}</div>
                                        <div class="small text-admin-muted">{{ $product->slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $product->category->name }}</td>
                            <td>{{ $product->classification->label() }}</td>
                            <td>
                                @forelse ($product->variants as $variant)
                                    <span class="d-inline-flex flex-column badge text-bg-light border text-start mb-1">
                                        <span>{{ $variant->size }} / {{ $variant->colour }}</span>
                                        <span class="fw-normal">{{ $variant->sku }} · {{ $variant->barcode }}</span>
                                    </span>
                                @empty
                                    <span class="text-admin-muted">None</span>
                                @endforelse
                            </td>
                            <td>{{ number_format($product->variants->sum(fn ($variant) => $variant->inventories->sum('quantity_on_hand'))) }}</td>
                            <td>₹{{ number_format((float) $product->price, 2) }}</td>
                            <td>
                                <span @class(['badge', 'text-bg-success' => $product->status === App\Enums\ProductStatus::Published, 'text-bg-secondary' => $product->status === App\Enums\ProductStatus::Draft])>
                                    {{ $product->status->label() }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                @can('view', $product)
                                    <a href="{{ route('admin.products.preview', $product) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">View</a>
                                @endcan
                                @can('update', $product)
                                    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-5 text-center text-admin-muted">No products match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="card-footer bg-white px-4 py-3">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
