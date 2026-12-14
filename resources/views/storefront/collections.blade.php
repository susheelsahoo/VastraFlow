@extends('layouts.storefront')

@section('title', 'All Collections — Gurniwaz Boutique')
@section('meta-description', 'Explore all categories and curated boutique collections at Gurniwaz Boutique.')

@section('content')
    <section class="shop-page section-pad">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('storefront.home') }}">Home</a>
                <span>/</span>
                <span style="color: var(--ink-primary);">All Collections</span>
            </nav>

            <div class="shop-page-heading">
                <div>
                    <span class="eyebrow">Signature Boutique Edits</span>
                    <h1 class="section-heading">All Collections</h1>
                    <p>Browse every category and curated edit across Gurniwaz Boutique.</p>
                </div>
                <a href="{{ route('storefront.home') }}" class="btn btn-secondary btn-sm">Back to home</a>
            </div>

            <div class="categories-grid categories-grid--wrap">
                @forelse ($categories as $category)
                    <a href="#collection-products" class="category-card" data-category-name="{{ $category['name'] }}" onclick="setCategoryFilter(this.dataset.categoryName)">
                        <img src="{{ $category['image'] }}" alt="{{ $category['name'] }} collection" loading="lazy">
                        <div class="category-card-body">
                            <div>
                                <div class="category-card-count">
                                    {{ $category['description'] ?: number_format($category['productsCount']).' styles' }}
                                </div>
                                <div class="category-card-name">{{ $category['name'] }}</div>
                            </div>
                            <span class="category-arrow" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                            </span>
                        </div>
                    </a>
                @empty
                    <p class="text-muted">New collections are coming soon.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section-pad" id="collection-products" style="padding-top: 10px;">
        <div class="container">
            <div class="section-header-row">
                <div>
                    <span class="eyebrow">Curated Edits &amp; Styles</span>
                    <h2 class="section-heading">Browse by Collection</h2>
                </div>
                <p class="section-subtitle">Select any curated edit or category below to filter matching styles.</p>
            </div>

            <div class="catalog-controls">
                <div class="filter-tabs" role="tablist" aria-label="Filter products by collection or category">
                    <button class="filter-tab active" data-category="All" onclick="setCategoryFilter('All')">All Collection</button>
                    @foreach ($collections as $collection)
                        @if ($collection->published_products_count > 0)
                            <button class="filter-tab" data-category="{{ $collection->name }}" onclick="setCategoryFilter(this.dataset.category)">{{ $collection->name }}</button>
                        @endif
                    @endforeach
                    @foreach ($categories as $category)
                        @if ($category['productsCount'] > 0)
                            <button class="filter-tab" data-category="{{ $category['name'] }}" onclick="setCategoryFilter(this.dataset.category)">{{ $category['name'] }}</button>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="products-grid" id="productsGrid" aria-live="polite">
                <!-- Populated from the published catalogue by store.js -->
            </div>
        </div>
    </section>
@endsection

@push('overlays')
    @include('storefront.partials.quick-view-modal')
@endpush

@push('catalogue-data')
    <script>
        window.storefrontCatalog = {{ Illuminate\Support\Js::from($catalogue) }};
        window.storefrontSelectedCategory = {{ Illuminate\Support\Js::from($selectedCategory) }};
    </script>
@endpush
