@extends('layouts.storefront')

@section('title', 'Shop All Styles — Gurniwaz Boutique')
@section('meta-description', 'Explore the full Gurniwaz Boutique collection of published suits, festive edits, and designer styles.')

@section('content')
    <section class="shop-page section-pad">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('storefront.home') }}">Home</a>
                <span>/</span>
                <span style="color: var(--ink-primary);">Shop all styles</span>
            </nav>

            <div class="shop-page-heading">
                <div>
                    <span class="eyebrow">Explore the collection</span>
                    <h1 class="section-heading">Shop all styles</h1>
                    <p>Browse every published piece from the Gurniwaz Boutique collection.</p>
                </div>
                <a href="{{ route('storefront.home') }}#collection" class="btn btn-secondary btn-sm">Back to latest arrivals</a>
            </div>

            <div class="catalog-controls">
                <div class="filter-tabs" role="tablist" aria-label="Filter products by category">
                    <button class="filter-tab active" data-category="All" onclick="setCategoryFilter('All')">All styles</button>
                    @foreach ($shopCategories as $category)
                        <button class="filter-tab" data-category="{{ $category->name }}" onclick="setCategoryFilter(this.dataset.category)">{{ $category->name }}</button>
                    @endforeach
                </div>

                <div class="sort-wrap">
                    <label for="catalogSort">Sort by</label>
                    <select id="catalogSort" class="sort-select">
                        <option value="featured">Latest</option>
                        <option value="price-asc">Price: Low to High</option>
                        <option value="price-desc">Price: High to Low</option>
                        <option value="rating">Most Reviewed</option>
                    </select>
                </div>
            </div>

            <div class="products-grid" id="productsGrid" aria-live="polite">
                <!-- Populated from the published catalogue by store.js -->
            </div>
        </div>
    </section>
@endsection

@push('catalogue-data')
    <script>
        window.storefrontCatalog = {{ Illuminate\Support\Js::from($catalogue) }};
    </script>
@endpush
