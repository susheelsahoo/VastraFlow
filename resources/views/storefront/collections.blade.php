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

                <div class="shop-page-heading">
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
                    <a href="{{ $selectedCollection ? route('storefront.collections') : route('storefront.home') }}" class="btn btn-secondary btn-sm">
                        {{ $selectedCollection ? 'All collections' : 'Back to home' }}
                    </a>
                </div>

                <div class="categories-grid categories-grid--wrap">
                    @forelse ($categories as $category)
                        <a href="{{ route('storefront.collections.category', ['category' => $category['slug']]) }}#collection-products" class="category-card">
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

                <div class="shop-page-heading">
                    <div>
                        <span class="eyebrow">Filtered Collection</span>
                        <h1 class="section-heading">{{ $selectedCategory }}</h1>
                        <p>Browse published {{ $selectedCategory }} styles across Gurniwaz Boutique.</p>
                    </div>
                    <a href="{{ route('storefront.collections') }}" class="btn btn-secondary btn-sm">View all collections</a>
                </div>
            @elseif ($selectedCollection)
                <div class="section-header-row">
                    <div>
                        <span class="eyebrow">{{ $selectedCollection->name }}</span>
                        <h2 class="section-heading">{{ $selectedCollection->name }} Products</h2>
                    </div>
                </div>
            @else
                <div class="section-header-row">
                    <div>
                        <span class="eyebrow">Curated Edits &amp; Styles</span>
                        <h2 class="section-heading">Browse by Collection</h2>
                    </div>
                    <p class="section-subtitle">Select any curated edit or category below to filter matching styles.</p>
                </div>
            @endif

            <div class="catalog-controls">
                <div class="filter-tabs" role="tablist" aria-label="Filter products by collection or category">
                    <button class="filter-tab @if (! $pageHeading) active @endif" data-category="All" onclick="setCategoryFilter('All')">All Collection</button>
                    @php
                        $categoryTabNames = collect($filterCategories)->pluck('name')->all();
                        $collectionTabNames = $collections->pluck('name')->all();
                    @endphp
                    @if ($pageHeading && ! in_array($pageHeading, $categoryTabNames, true) && ! in_array($pageHeading, $collectionTabNames, true))
                        <button class="filter-tab active" data-category="{{ $pageHeading }}" onclick="setCategoryFilter(this.dataset.category)">{{ $pageHeading }}</button>
                    @endif
                    @if ($selectedCollection)
                        <button class="filter-tab active" data-category="{{ $selectedCollection->name }}" onclick="setCategoryFilter(this.dataset.category)">{{ $selectedCollection->name }}</button>
                    @endif
                    @foreach ($collections as $collection)
                        @if ($collection->published_products_count > 0 && $selectedCollection?->id !== $collection->id)
                            <button class="filter-tab @if ($pageHeading === $collection->name) active @endif" data-category="{{ $collection->name }}" onclick="setCategoryFilter(this.dataset.category)">{{ $collection->name }}</button>
                        @endif
                    @endforeach
                    @foreach ($filterCategories as $category)
                        @if ($category['productsCount'] > 0 || ($selectedCollection && in_array($category['name'], $collectionCategoryNames ?? [], true)))
                            <button class="filter-tab @if ($pageHeading === $category['name']) active @endif" data-category="{{ $category['name'] }}" onclick="setCategoryFilter(this.dataset.category)">{{ $category['name'] }}</button>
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
        window.storefrontSelectedCategory = {{ Illuminate\Support\Js::from($selectedCategory ?? $selectedCollection?->name) }};
        window.storefrontSelectedCollection = {{ Illuminate\Support\Js::from($selectedCollection?->name) }};
        window.storefrontCollectionCategoryNames = {{ Illuminate\Support\Js::from($collectionCategoryNames ?? []) }};
    </script>
@endpush
