@extends('layouts.admin')

@section('title', 'Edit Category')
@section('page-title', 'Edit Category')
@section('page-subtitle', 'Update the category details, home page image, and storefront visibility.')

@section('content')
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.catalogue.categories.partials.form', ['submitLabel' => 'Save category'])
    </form>

    <section class="admin-card card catalogue-list-card overflow-hidden mt-4" aria-labelledby="category-products-heading">
        <header class="inventory-list-header">
            <div>
                <span class="dashboard-section-kicker">Category products</span>
                <h2 id="category-products-heading" class="h5 fw-bold mb-0">Products in {{ $category->name }}</h2>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="inventory-result-count"><strong>{{ number_format($category->products->count()) }}</strong> {{ str('product')->plural($category->products->count()) }}</span>
                @can('create', App\Models\Product::class)
                    <a href="{{ route('admin.products.create', ['category_id' => $category->id]) }}" class="btn btn-sm btn-admin-primary">Add product</a>
                @endcan
            </div>
        </header>

        <div class="table-responsive catalogue-table-wrap">
            <table class="table catalogue-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Variants</th>
                        <th scope="col">Store stock</th>
                        <th scope="col">Price</th>
                        <th scope="col">Visibility</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($category->products as $product)
                        @php
                            $primaryImage = $product->images->first();
                            $availableQuantity = $product->variants->sum(fn ($variant) => $variant->inventories->sum(fn ($inventory) => $inventory->availableQuantity()));
                            $onHandQuantity = $product->variants->sum(fn ($variant) => $variant->inventories->sum('quantity_on_hand'));
                        @endphp
                        <tr>
                            <td>
                                <div class="catalogue-product-cell">
                                    @if ($primaryImage)
                                        <img src="{{ Storage::disk('public')->url($primaryImage->path) }}" alt="{{ $primaryImage->alt_text ?: $product->name }}" class="catalogue-product-image" loading="lazy" decoding="async">
                                    @else
                                        <span class="catalogue-product-image catalogue-product-image-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                                    @endif
                                    <div class="catalogue-product-copy">
                                        <a href="{{ route('admin.products.preview', $product) }}" class="catalogue-product-name-link" target="_blank" rel="noopener">
                                            {{ $product->name }}
                                        </a>
                                        <span>{{ $product->slug }}</span>
                                        @if (filled($product->description))
                                            <span title="{{ $product->description }}">{{ Illuminate\Support\Str::limit($product->description, 65) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="catalogue-variant-summary">
                                    <strong>{{ $product->variants->count() }}</strong>
                                    <span>{{ str('variant')->plural($product->variants->count()) }}</span>
                                </div>
                            </td>
                            <td>
                                <strong class="catalogue-stock-available">{{ number_format($availableQuantity) }} <small>available</small></strong>
                                <span class="catalogue-stock-total">{{ number_format($onHandQuantity) }} on hand</span>
                            </td>
                            <td>
                                @if ((float) $product->original_price > (float) $product->price)
                                    <span class="catalogue-original-price">₹{{ number_format((float) $product->original_price, 2) }}</span>
                                @endif
                                <strong class="catalogue-price">₹{{ number_format((float) $product->price, 2) }}</strong>
                            </td>
                            <td>
                                <span @class(['catalogue-status', 'is-published' => $product->status === App\Enums\ProductStatus::Published, 'is-draft' => $product->status === App\Enums\ProductStatus::Draft])>
                                    <i></i>{{ $product->status->label() }}
                                </span>
                            </td>
                            <td>
                                <div class="catalogue-row-actions">
                                    <a href="{{ route('admin.products.preview', $product) }}" class="catalogue-action-button" target="_blank" rel="noopener">View</a>
                                    @can('update', $product)
                                        <a href="{{ route('admin.products.edit', $product) }}" class="catalogue-action-button">Edit</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="inventory-empty-state">
                                    <span aria-hidden="true">PR</span>
                                    <strong>No products in this category yet</strong>
                                    <p>Add a product or assign existing products to {{ $category->name }}.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
