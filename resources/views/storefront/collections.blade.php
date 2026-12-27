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
    @php($searchQueryParam = trim((string) request()->query('q', '')))
    @if (! $selectedCategory && $searchQueryParam === '')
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
                            <img src="{{ $category['image'] }}" alt="{{ $category['name'] }} collection" loading="lazy" decoding="async">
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

    <section class="{{ ($selectedCategory || $searchQueryParam !== '') ? 'shop-page ' : '' }}section-pad" id="collection-products" @unless ($selectedCategory || $searchQueryParam !== '') style="padding-top: 10px;" @endunless>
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
            @elseif ($searchQueryParam !== '')
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('storefront.home') }}">Home</a>
                    <span>/</span>
                    <a href="{{ route('storefront.collections') }}">All Collections</a>
                    <span>/</span>
                    <span style="color: var(--ink-primary);">Search: {{ $searchQueryParam }}</span>
                </nav>

                <div class="policy-hero-banner">
                    <div>
                        <span class="eyebrow">Boutique Search</span>
                        <h1 class="section-heading">Results for “{{ $searchQueryParam }}”</h1>
                        <p>Showing matching ensembles across Gurniwaz Boutique.</p>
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
                <aside class="catalog-sidebar" id="catalogSidebar" aria-label="Product filters">
                    <div class="catalog-sidebar-top">
                        <h2 class="catalog-sidebar-heading">Filters</h2>
                        <button type="button" class="catalog-reset-btn" id="clearFiltersSidebarBtn" onclick="resetCatalogFilters()" hidden>Reset all</button>
                    </div>

                    <div class="filter-sidebar-group filter-sidebar-group--search">
                        <label for="catalogSidebarSearch" class="sr-only">Search within styles</label>
                        <div class="sidebar-search-wrap">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input id="catalogSidebarSearch" type="search" placeholder="Search styles, fabric..." autocomplete="off">
                        </div>
                    </div>

                    <div class="filter-sidebar-group">
                        <h3>Categories</h3>
                        <div class="filter-tabs" role="group" aria-label="Filter products by category">
                            @if ($selectedCollection)
                                <button type="button" class="filter-tab active" data-category="{{ $selectedCollection->name }}" onclick="setCategoryFilter(this.dataset.category)">
                                    <span>All in {{ $selectedCollection->name }}</span>
                                </button>
                            @endif
                            <button type="button" class="filter-tab @if (! $pageHeading) active @endif" data-category="All" onclick="setCategoryFilter('All')">
                                <span>All Categories</span>
                                <span class="filter-count">{{ count($catalogue) }}</span>
                            </button>
                            @foreach (collect($filterCategories)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $category)
                                @if ($category['productsCount'] > 0)
                                    <button type="button" class="filter-tab @if ($selectedCategory === $category['name']) active @endif" data-category="{{ $category['name'] }}" onclick="setCategoryFilter(this.dataset.category)">
                                        <span>{{ $category['name'] }}</span>
                                        <span class="filter-count">{{ $category['productsCount'] }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="filter-sidebar-group">
                        <h3>Tailoring Style</h3>
                        <div class="style-filter-pills" role="group" aria-label="Filter products by tailoring style">
                            <button type="button" class="style-filter-pill active" data-style="All" onclick="setStyleFilter('All')">All</button>
                            <button type="button" class="style-filter-pill" data-style="Stitched" onclick="setStyleFilter('Stitched')">Stitched</button>
                            <button type="button" class="style-filter-pill" data-style="Unstitched" onclick="setStyleFilter('Unstitched')">Unstitched</button>
                        </div>
                    </div>

                    <div class="filter-sidebar-group">
                        <h3>Price range</h3>
                        <div class="price-filter">
                            <div class="price-filter-field">
                                <label for="priceMin">Min price</label>
                                <div class="price-input-wrap">
                                    <span class="price-currency" aria-hidden="true">₹</span>
                                    <input id="priceMin" type="number" min="0" step="1" inputmode="numeric" placeholder="0">
                                </div>
                            </div>
                            <div class="price-filter-field">
                                <label for="priceMax">Max price</label>
                                <div class="price-input-wrap">
                                    <span class="price-currency" aria-hidden="true">₹</span>
                                    <input id="priceMax" type="number" min="0" step="1" inputmode="numeric" placeholder="5000">
                                </div>
                            </div>
                        </div>
                        <div class="price-presets" role="group" aria-label="Quick price brackets">
                            <button type="button" class="price-preset-btn" data-price-min="" data-price-max="2000" onclick="applyPricePreset(null, 2000)">Under ₹2,000</button>
                            <button type="button" class="price-preset-btn" data-price-min="2000" data-price-max="3500" onclick="applyPricePreset(2000, 3500)">₹2,000 – ₹3,500</button>
                            <button type="button" class="price-preset-btn" data-price-min="3500" data-price-max="" onclick="applyPricePreset(3500, null)">₹3,500+</button>
                        </div>
                    </div>

                    <div class="filter-sidebar-group">
                        <h3>Boutique Highlights</h3>
                        <div class="filter-checkbox-list">
                            <label class="filter-checkbox-row" for="filterOnSale">
                                <input type="checkbox" id="filterOnSale">
                                <span>Festive Offers (On Sale)</span>
                            </label>
                            <label class="filter-checkbox-row" for="filterWithVideo">
                                <input type="checkbox" id="filterWithVideo">
                                <span>With Runway Video</span>
                            </label>
                        </div>
                    </div>
                </aside>
                <div class="catalog-main">
                    <div class="catalog-toolbar">
                        <button type="button" class="catalog-mobile-filter-btn" id="mobileFilterToggle" aria-expanded="false" aria-controls="catalogSidebar">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
                            <span>Filters</span>
                        </button>
                        <div class="catalog-sort">
                            <label for="catalogSort">Sort by</label>
                            <select id="catalogSort" aria-label="Sort products">
                                <option value="featured">Featured</option>
                                <option value="relevant">Most relevant</option>
                                <option value="best-selling">Best selling</option>
                                <option value="price-asc">Price, low to high</option>
                                <option value="price-desc">Price, high to low</option>
                                <option value="date-desc">Date, new to old</option>
                                <option value="date-asc">Date, old to new</option>
                                <option value="name-asc">Alphabetically, A–Z</option>
                                <option value="name-desc">Alphabetically, Z–A</option>
                            </select>
                        </div>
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
