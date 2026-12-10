@extends('layouts.pos')

@section('title', 'Point of Sale Preview')

@section('content')
    <div class="pos-workspace">
        <section class="pos-catalogue" aria-labelledby="posCatalogueTitle">
            <div class="pos-catalogue-heading">
                <div>
                    <span class="pos-eyebrow">{{ $storeLabel }} catalogue</span>
                    <h1 id="posCatalogueTitle">Point of Sale</h1>
                    <p>Scan a barcode or select an available item.</p>
                </div>
                <div class="pos-session-card">
                    <span>Today’s preview</span>
                    <strong>₹0.00</strong>
                    <small>0 completed sales</small>
                </div>
            </div>

            <div class="pos-search-panel">
                <div class="pos-barcode-input">
                    <span aria-hidden="true">▥</span>
                    <input type="search" data-product-search aria-label="Scan barcode or search products" placeholder="Scan barcode, enter SKU, or search products">
                    <kbd>F2</kbd>
                </div>
                <button type="button" class="btn pos-scan-button" data-preview-action="Scanner input will use the approved barcode model and hardware.">
                    Scan item
                </button>
            </div>

            <div class="pos-category-tabs" role="tablist" aria-label="Product categories">
                <button type="button" class="is-active" data-category="All">All items</button>
                <button type="button" data-category="Stitched">Stitched</button>
                <button type="button" data-category="Unstitched">Unstitched</button>
                <button type="button" data-category="Festive">Festive edit</button>
                <button type="button" data-category="Co-ord">Co-ord sets</button>
            </div>

            <div class="pos-products-grid" data-product-grid>
                <x-pos.product-card name="Asmaira Velvet Suit" category="Stitched" :price="3499" :stock="8" image="{{ asset('storefront/assets/images/gurniwaz-velvet-suit.svg') }}" barcode="890100100001" variant="Royal Maroon · M" />
                <x-pos.product-card name="Noorani Phiran & Potli" category="Festive" :price="3999" :stock="3" image="{{ asset('storefront/assets/images/gurniwaz-phiran-potli.svg') }}" barcode="890100100002" variant="Emerald Zari · M" />
                <x-pos.product-card name="Meher Crepe Anarkali" category="Stitched" :price="4499" :stock="6" image="{{ asset('storefront/assets/images/gurniwaz-anarkali.svg') }}" barcode="890100100003" variant="Peacock Slate · S" />
                <x-pos.product-card name="Aarina Kaftan Co-ord" category="Co-ord" :price="3299" :stock="4" image="{{ asset('storefront/assets/images/gurniwaz-kaftan-coord.svg') }}" barcode="890100100004" variant="Rust Terracotta · S/M" />
                <x-pos.product-card name="Zoya Knitted Suit" category="Unstitched" :price="4299" :stock="7" image="{{ asset('storefront/assets/images/gurniwaz-knitted-suit.svg') }}" barcode="890100100005" variant="Mulberry Plum · 5m" />
                <x-pos.product-card name="Ruhani Chikankari Suit" category="Unstitched" :price="2799" :stock="12" image="{{ asset('storefront/assets/images/gurniwaz-cotton-suit.svg') }}" barcode="890100100006" variant="Sage Mist · 3-Piece" />
                <x-pos.product-card name="Saira Velvet Dress" category="Stitched" :price="3199" :stock="2" image="{{ asset('storefront/assets/images/gurniwaz-velvet-dress.svg') }}" barcode="890100100007" variant="Aubergine · L" />
                <x-pos.product-card name="Hoor Bridal Organza" category="Festive" :price="4899" :stock="5" image="{{ asset('storefront/assets/images/gurniwaz-organza-suit.svg') }}" barcode="890100100008" variant="Sindoor Rust · Semi-Stitched" />
            </div>

            <div class="pos-no-results" data-no-results hidden>
                <strong>No matching products</strong>
                <span>Try another name, SKU, or barcode.</span>
            </div>
        </section>

        @include('pos.partials.cart')
    </div>
@endsection
