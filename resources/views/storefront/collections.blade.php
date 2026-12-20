@extends('layouts.storefront')

@php
    $pageHeading = $selectedCategory ?? $selectedCollection?->name;
    $filterCategories = $allCategories ?? $categories;
@endphp

@section('title', ($pageHeading ? $pageHeading.' — ' : 'All Collections — ').'Gurniwaz Boutique')
@section('meta-description', $pageHeading
    ? "Explore published {$pageHeading} ensembles at Gurniwaz Boutique."
    : 'Explore all categories and curated boutique collections at Gurniwaz Boutique.')

@section('content')
    @if (! $selectedCategory)
        <section class="shop-page section-pad">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('storefront.home') }}">Home</a>
                    <span>/</span>
                    @if ($selectedCollection)
                        <a href="{{ route('storefront.collections') }}">All Collections</a>
                        <span>/</span>
                        <span style="color: var(--ink-primary);">{{ $selectedCollection->name }}</span>
                    @else
                        <span style="color: var(--ink-primary);">All Collections</span>
                    @endif
                </nav>

                <div class="policy-hero-banner">
                    <div>
                        <span class="eyebrow">{{ $selectedCollection ? 'Collection Categories' : 'Signature Boutique Edits' }}</span>
                        <h1 class="section-heading">{{ $selectedCollection ? $selectedCollection->name : 'All Collections' }}</h1>
                        <p>
                            @if ($selectedCollection)
                                Choose a category in {{ $selectedCollection->name }} to view its products.
                            @else
                                Browse every category and curated edit across Gurniwaz Boutique.
                            @endif
                        </p>
                    </div>
                    <a href="{{ $selectedCollection ? route('storefront.collections') : route('storefront.home') }}" class="btn btn-outline-light btn-sm">
                        {{ $selectedCollection ? 'All collections' : 'Back to home' }}
                    </a>
                </div>

                <div class="categories-grid categories-grid--wrap">
                    @forelse ($categories as $category)
                        <a href="{{ route('storefront.collections.category', ['category' => $category['slug']]) }}" class="category-card">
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
    @endif

    <section class="{{ $selectedCategory ? 'shop-page ' : '' }}section-pad" id="collection-products" @unless ($selectedCategory) style="padding-top: 10px;" @endunless>
        <div class="container">
            @if ($selectedCategory)
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('storefront.home') }}">Home</a>
                    <span>/</span>
                    <a href="{{ route('storefront.collections') }}">All Collections</a>
                    <span>/</span>
                    <span style="color: var(--ink-primary);">{{ $selectedCategory }}</span>
                </nav>

                <div class="policy-hero-banner">
                    <div>
                        <span class="eyebrow">Filtered Collection</span>
                        <h1 class="section-heading">{{ $selectedCategory }}</h1>
                        <p>Browse published {{ $selectedCategory }} styles across Gurniwaz Boutique.</p>
                    </div>
                    <a href="{{ route('storefront.collections') }}" class="btn btn-outline-light btn-sm">View all collections</a>
                </div>
            @elseif ($selectedCollection)
                <div class="section-header-row">
                    <div>
                        <span class="eyebrow">{{ $selectedCollection->name }}</span>
                        <h2 class="section-heading">{{ $selectedCollection->name }} Products</h2>
                    </div>
                </div>
            @endif

            <div class="catalog-layout">
                <aside class="catalog-sidebar" aria-label="Product filters">
                    <h2 class="catalog-sidebar-heading">Filters</h2>
                    <div class="filter-sidebar-group">
                        <h3>Categories</h3>
                        <div class="filter-tabs" role="group" aria-label="Filter products by category">
                            <button class="filter-tab @if (! $pageHeading) active @endif" data-category="All" onclick="setCategoryFilter('All')">All Categories</button>
                            @foreach (collect($filterCategories)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $category)
                                @if ($category['productsCount'] > 0)
                                    <button class="filter-tab @if ($pageHeading === $category['name']) active @endif" data-category="{{ $category['name'] }}" onclick="setCategoryFilter(this.dataset.category)">{{ $category['name'] }}</button>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    <div class="filter-sidebar-group">
                        <h3>Price range</h3>
                        <div class="price-filter">
                            <div class="price-filter-field">
                                <label for="priceMin">Minimum price</label>
                                <input id="priceMin" type="number" min="0" step="100" inputmode="numeric">
                            </div>
                            <div class="price-filter-field">
                                <label for="priceMax">Maximum price</label>
                                <input id="priceMax" type="number" min="0" step="100" inputmode="numeric">
                            </div>
                        </div>
                    </div>
                </aside>
                <div class="catalog-main">
                    <div class="catalog-sort">
                        <label for="catalogSort">Sort by:</label>
                        <select id="catalogSort" aria-label="Sort products">
                            <option value="featured">Featured</option>
                            <option value="relevant">Most relevant</option>
                            <option value="best-selling">Best selling</option>
                            <option value="name-asc">Alphabetically, A–Z</option>
                            <option value="name-desc">Alphabetically, Z–A</option>
                            <option value="price-asc">Price, low to high</option>
                            <option value="price-desc">Price, high to low</option>
                            <option value="date-asc">Date, old to new</option>
                            <option value="date-desc">Date, new to old</option>
                        </select>
                    </div>
                    <div class="products-grid" id="productsGrid" aria-live="polite">
                        <!-- Populated from the published catalogue by store.js -->
                    </div>
                </div>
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
        window.storefrontSelectedCategory = {{ Illuminate\Support\Js::from($selectedCategory ?? $selectedCollection?->name) }};
        window.storefrontSelectedCollection = {{ Illuminate\Support\Js::from($selectedCollection?->name) }};
        window.storefrontCollectionCategoryNames = {{ Illuminate\Support\Js::from($collectionCategoryNames ?? []) }};
        window.storefrontCollectionCategoryNamesByName = {{ Illuminate\Support\Js::from($collectionCategoryNamesByName ?? []) }};
    </script>
@endpush
