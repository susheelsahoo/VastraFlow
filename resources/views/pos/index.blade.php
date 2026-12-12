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
            </div>

            <div class="pos-products-grid" data-product-grid>
                @forelse ($products as $product)
                    @php($primaryImage = $product->images->first())
                    @foreach ($product->variants as $variant)
                        @php($availableQuantity = $variant->inventories->sum(fn ($inventory) => $inventory->availableQuantity()))
                        <x-pos.product-card
                            :name="$product->name"
                            :category="$product->classification->label()"
                            :price="(float) $product->price"
                            :original-price="(float) $product->original_price"
                            :stock="$availableQuantity"
                            :image="$primaryImage ? Illuminate\Support\Facades\Storage::disk('public')->url($primaryImage->path) : asset('storefront/assets/images/gurniwaz-velvet-suit.svg')"
                            :barcode="$variant->barcode"
                            :sku="$variant->sku"
                            :variant="$variant->colour.' · '.$variant->size"
                        />
                    @endforeach
                @empty
                    <div class="pos-empty-catalogue">
                        <strong>No published products are available</strong>
                        <span>Publish a product with active variants in Admin Catalogue to show it here.</span>
                    </div>
                @endforelse
            </div>

            <div class="pos-no-results" data-no-results hidden>
                <strong>No matching products</strong>
                <span>Try another name, SKU, or barcode.</span>
            </div>
        </section>

        @include('pos.partials.cart')
    </div>
@endsection
