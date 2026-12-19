@extends('layouts.storefront')

@section('title', 'Stitched & Unstitched Dresses — Gurniwaz Boutique')
@section('meta-description', 'Explore ready-to-wear stitched suits and dresses alongside unstitched embroidered sets at Gurniwaz Boutique.')

@section('content')
    <section class="shop-page section-pad">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('storefront.home') }}">Home</a>
                <span>/</span>
                <span style="color: var(--ink-primary);">Stitched &amp; Unstitched</span>
            </nav>

            <div class="policy-hero-banner">
                <div>
                    <span class="eyebrow">Tailoring &amp; Fabric Edit</span>
                    <h1 class="section-heading">Stitched &amp; Unstitched Dresses</h1>
                    <p>Switch seamlessly between ready-to-wear stitched outfits ({{ $stitchedCount }}) and unstitched 3-piece ensembles ({{ $unstitchedCount }}).</p>
                </div>
                <a href="{{ route('storefront.home') }}#story" class="btn btn-outline-light btn-sm">Back to home</a>
            </div>

            <div class="catalog-controls">
                <div class="filter-tabs" role="tablist" aria-label="Filter dresses by tailoring type">
                    <button class="filter-tab active" data-category="All" onclick="setCategoryFilter('All')">All Dresses ({{ $stitchedCount + $unstitchedCount }})</button>
                    <button class="filter-tab" data-category="Stitched" onclick="setCategoryFilter('Stitched')">Stitched ({{ $stitchedCount }})</button>
                    <button class="filter-tab" data-category="Unstitched" onclick="setCategoryFilter('Unstitched')">Unstitched ({{ $unstitchedCount }})</button>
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
    </script>
@endpush
