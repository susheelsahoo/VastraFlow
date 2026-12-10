@props([
    'name',
    'category',
    'price',
    'stock',
    'image',
    'barcode',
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
    data-variant="{{ $variant }}"
>
    <div class="pos-product-media">
        <img src="{{ $image }}" alt="{{ $name }}">
        <span @class(['pos-stock-badge', 'is-low' => $stock <= 4])>{{ $stock }} in stock</span>
    </div>
    <div class="pos-product-body">
        <span class="pos-product-category">{{ $category }}</span>
        <h2>{{ $name }}</h2>
        <p>{{ $variant }}</p>
        <div class="d-flex align-items-center justify-content-between gap-2">
            <strong>₹{{ number_format($price) }}</strong>
            <button type="button" class="btn pos-add-button" data-add-product aria-label="Add {{ $name }} to cart">+</button>
        </div>
    </div>
</article>
