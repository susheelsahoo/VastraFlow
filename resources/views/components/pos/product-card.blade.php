@props([
    'name',
    'category',
    'price',
    'originalPrice' => null,
    'stock',
    'image',
    'barcode',
    'variantId',
    'sku',
    'variant',
])

<article
    {{ $attributes->merge(['class' => 'pos-product-card']) }}
    data-pos-product
    data-name="{{ $name }}"
    data-category="{{ $category }}"
    data-price="{{ $price }}"
    data-stock="{{ $stock }}"
    data-image="{{ $image }}"
    data-barcode="{{ $barcode }}"
    data-variant-id="{{ $variantId }}"
    data-sku="{{ $sku }}"
    data-variant="{{ $variant }}"
>
    <div class="pos-product-media">
        <img src="{{ $image }}" alt="{{ $name }}">
        <span @class(['pos-stock-badge', 'is-low' => $stock > 0 && $stock <= 4, 'is-out' => $stock <= 0])>{{ $stock > 0 ? $stock.' in stock' : 'Out of stock' }}</span>
    </div>
    <div class="pos-product-body">
        <span class="pos-product-category">{{ $category }}</span>
        <h2>{{ $name }}</h2>
        <p>{{ $variant }}</p>
        <small class="pos-product-identifier">{{ $sku }} · {{ $barcode }}</small>
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="pos-product-pricing">
                @if ($originalPrice !== null && (float) $originalPrice > (float) $price)
                    <small>₹{{ number_format((float) $originalPrice) }}</small>
                @endif
                <strong>₹{{ number_format((float) $price) }}</strong>
            </div>
            <button type="button" class="btn pos-add-button" data-add-product aria-label="Add {{ $name }} to cart" @disabled($stock <= 0)>+</button>
        </div>
    </div>
</article>
