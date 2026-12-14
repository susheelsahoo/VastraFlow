@extends('layouts.storefront')

@section('title', $product->name.' — Gurniwaz Boutique')
@section('meta-description', $product->description)
@section('main-class', 'container')

@php
    $primaryImage = $product->images->first();
    $primaryImageUrl = $primaryImage
        ? Storage::disk('public')->url($primaryImage->path)
        : asset('ecommerce/assets/images/velvet-cutwork-plazo-wine.jpeg');
    $variantOptions = $product->variants->map(fn ($variant) => [
        'id' => $variant->id,
        'sku' => $variant->sku,
        'colour' => $variant->colour,
        'size' => $variant->size,
        'availableQuantity' => $variant->inventories->sum(
            fn ($inventory) => max(0, $inventory->quantity_on_hand - $inventory->quantity_reserved)
        ),
    ])->values();
    $selectedVariant = $variantOptions->first(fn ($variant) => $variant['availableQuantity'] > 0)
        ?? $variantOptions->first();
    $colours = $variantOptions->pluck('colour')->unique()->values();
    $sizes = $variantOptions->pluck('size')->unique()->values();
    $colourSwatchPalette = [
        'peacock' => '#277a83',
        'terracotta' => '#b75f43',
        'aubergine' => '#54294d',
        'emerald' => '#14745b',
        'mulberry' => '#702c4e',
        'plum' => '#693a70',
        'wine' => '#722f45',
        'maroon' => '#762c3e',
        'navy' => '#263957',
        'slate' => '#65747d',
        'sage' => '#8b9b7d',
        'rust' => '#a54e35',
        'cream' => '#e8ddc5',
        'beige' => '#c8b79b',
        'gold' => '#c3a04d',
        'yellow' => '#e0bf46',
        'orange' => '#d47a35',
        'brown' => '#79533d',
        'black' => '#262326',
        'white' => '#f7f5f1',
        'grey' => '#929294',
        'gray' => '#929294',
        'blue' => '#3d6f9c',
        'green' => '#4d8054',
        'pink' => '#d58a9f',
        'purple' => '#805b9b',
        'red' => '#b43d46',
    ];
    $colourSwatch = function (string $colour) use ($colourSwatchPalette): string {
        $normalizedColour = mb_strtolower($colour);

        foreach ($colourSwatchPalette as $colourName => $hexValue) {
            if (str_contains($normalizedColour, $colourName)) {
                return $hexValue;
            }
        }

        return '#b9a9a0';
    };
@endphp

@section('content')
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('storefront.home') }}">Home</a>
        <span>/</span>
        <a href="{{ route('storefront.home') }}#collection">{{ $product->category->name }}</a>
        <span>/</span>
        <span style="color: var(--ink-primary);">{{ $product->name }}</span>
    </nav>

    <section class="pdp-grid">
        <div class="pdp-gallery">
            <div class="pdp-main-img">
                <img id="previewMainImage" src="{{ $primaryImageUrl }}" alt="{{ $primaryImage?->alt_text ?: $product->name }}">
            </div>

            @if ($product->images->count() > 1)
                <div class="pdp-thumbnails" aria-label="Product images">
                    @foreach ($product->images as $image)
                        <button type="button" class="pdp-thumbnail @if ($loop->first) active @endif" data-preview-image="{{ Storage::disk('public')->url($image->path) }}" data-preview-alt="{{ $image->alt_text ?: $product->name }}">
                            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="pdp-info">
            <span class="eyebrow">{{ $product->category->name }} · {{ $product->classification->label() }}</span>
            <h1 class="pdp-title">{{ $product->name }}</h1>

            <div class="pdp-price-row">
                @if ((float) $product->original_price > (float) $product->price)
                    <del class="pdp-original-price">₹{{ number_format((float) $product->original_price, 2) }}</del>
                @endif
                <span>₹{{ number_format((float) $product->price, 2) }}</span>
                <span class="product-rating" style="font-size: 0.88rem; margin-left: auto;">GST included</span>
            </div>

            <div class="stock-pill" id="variantAvailability">
                <span class="hero-pill-dot"></span>
                <span id="variantAvailabilityText">{{ ($selectedVariant['availableQuantity'] ?? 0) > 0 ? (($publicPreview ?? false) ? 'In stock' : $selectedVariant['availableQuantity'].' available across our boutiques') : 'Currently out of stock' }}</span>
            </div>

            <p style="color: var(--ink-secondary); line-height: 1.7;">{{ $product->description }}</p>

            @if ($colours->isNotEmpty())
                <div class="variant-group">
                    <label>Shade / Colour: <span id="selectedColour">{{ $selectedVariant['colour'] ?? '' }}</span></label>
                    <div class="variant-pills">
                        @foreach ($colours as $colour)
                            <button type="button" class="variant-pill variant-colour-pill @if ($colour === ($selectedVariant['colour'] ?? null)) active @endif" data-variant-colour="{{ $colour }}" aria-label="{{ $colour }}" title="{{ $colour }}">
                                <span class="variant-colour-swatch" style="--variant-swatch: {{ $colourSwatch($colour) }}" aria-hidden="true"></span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($sizes->isNotEmpty())
                <div class="variant-group">
                    <label>Size / Stitching</label>
                    <div class="variant-pills">
                        @foreach ($sizes as $size)
                            @php($initialSizeVariant = $variantOptions->first(fn ($variant) => $variant['colour'] === ($selectedVariant['colour'] ?? null) && $variant['size'] === $size))
                            <button
                                type="button"
                                class="variant-pill @if ($size === ($selectedVariant['size'] ?? null)) active @endif"
                                data-variant-size="{{ $size }}"
                                @disabled(! $initialSizeVariant || $initialSizeVariant['availableQuantity'] <= 0)
                            >{{ $size }}{{ $initialSizeVariant && $initialSizeVariant['availableQuantity'] <= 0 ? ' — Out of stock' : '' }}</button>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($selectedVariant)
                <p class="small" id="selectedVariantSummary" style="color: var(--ink-muted);">Selected: {{ $selectedVariant['colour'] }} · {{ $selectedVariant['size'] }}</p>
            @endif

            <div class="pdp-actions">
                <div class="qty-stepper" style="height: 48px; padding: 0 6px;">
                    <button type="button" data-quantity-change="-1" aria-label="Decrease quantity">−</button>
                    <span id="previewQuantity">1</span>
                    <button type="button" data-quantity-change="1" aria-label="Increase quantity">+</button>
                </div>
                <button type="button" class="btn btn-primary" style="flex: 1;" data-preview-action>Add to Bag</button>
                <button type="button" class="btn btn-accent" data-preview-action>Buy Now</button>
            </div>

            <div class="accordion-list">
                <details class="accordion-item" open>
                    <summary>Product Details</summary>
                    <p>{{ $product->description }}</p>
                </details>
                <details class="accordion-item">
                    <summary>Available Variants</summary>
                    <p>{{ $product->variants->map(fn ($variant) => $variant->colour.' · '.$variant->size)->join(' | ') ?: 'No active variants are currently available.' }}</p>
                </details>
                <details class="accordion-item">
                    <summary>Shipping &amp; 7-Day Exchanges</summary>
                    <p>Free shipping on eligible prepaid orders. Exchange availability is subject to the boutique return policy.</p>
                </details>
            </div>
        </div>
    </section>

    <section class="section-pad" style="border-top: 1px solid var(--border-light);">
        <div class="container">
            <div class="section-header-row">
                <div>
                    <span class="eyebrow">Customer feedback</span>
                    <h2 class="section-heading">Reviews @if ($product->approved_reviews_count) <small class="text-muted">({{ $product->approved_reviews_count }})</small> @endif</h2>
                    @if ($product->approved_reviews_count)
                        <p class="section-subtitle">★ {{ number_format((float) $product->reviews_avg_rating, 1) }} out of 5</p>
                    @endif
                </div>
            </div>

            @if (session('review_submitted'))
                <div class="alert alert-success" role="status">{{ session('review_submitted') }}</div>
            @endif

            <div class="row g-4">
                <div class="col-12 col-lg-7">
                    @forelse ($product->reviews as $review)
                        <article class="admin-card card mb-3"><div class="card-body">
                            <div class="d-flex justify-content-between gap-3"><strong>{{ $review->reviewer_name }}</strong><span aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span></div>
                            @if ($review->title)<h3 class="h6 mt-2">{{ $review->title }}</h3>@endif
                            <p class="mb-2">{{ $review->body }}</p>
                            <small class="text-admin-muted">{{ $review->created_at->format('d M Y') }}</small>
                        </div></article>
                    @empty
                        <p class="text-admin-muted">No approved reviews yet. Be the first to share your feedback.</p>
                    @endforelse
                </div>
                <div class="col-12 col-lg-5">
                    <div class="admin-card card"><div class="card-body p-4">
                        <h3 class="h5">Write a review</h3>
                        <p class="small text-admin-muted">Reviews are available for completed purchases and appear after approval.</p>
                        <form method="POST" action="{{ route('storefront.products.reviews.store', $product->slug) }}">
                            @csrf
                            <div class="mb-3"><label for="reviewer_name" class="form-label">Your name</label><input id="reviewer_name" name="reviewer_name" value="{{ old('reviewer_name') }}" class="form-control @error('reviewer_name') is-invalid @enderror" maxlength="120" required>@error('reviewer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label for="order_number" class="form-label">Completed order reference</label><input id="order_number" name="order_number" value="{{ old('order_number') }}" class="form-control @error('order_number') is-invalid @enderror" maxlength="32" required>@error('order_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label for="reviewer_email" class="form-label">Checkout email</label><input type="email" id="reviewer_email" name="reviewer_email" value="{{ old('reviewer_email') }}" class="form-control @error('reviewer_email') is-invalid @enderror" maxlength="254" required>@error('reviewer_email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label for="rating" class="form-label">Rating</label><select id="rating" name="rating" class="form-select @error('rating') is-invalid @enderror" required><option value="">Choose a rating</option>@foreach (range(5, 1) as $rating)<option value="{{ $rating }}" @selected((string) old('rating') === (string) $rating)>{{ $rating }} {{ $rating === 1 ? 'star' : 'stars' }}</option>@endforeach</select>@error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label for="title" class="form-label">Review title (optional)</label><input id="title" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" maxlength="150">@error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label for="body" class="form-label">Your review</label><textarea id="body" name="body" rows="4" class="form-control @error('body') is-invalid @enderror" minlength="10" maxlength="5000" required>{{ old('body') }}</textarea>@error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <button type="submit" class="btn btn-primary">Submit review</button>
                        </form>
                    </div></div>
                </div>
            </div>
        </div>
    </section>

    @if ($relatedProducts->isNotEmpty())
        <section class="section-pad" style="border-top: 1px solid var(--border-light); padding-top: 56px;">
            <div class="section-header-row">
                <div>
                    <span class="eyebrow">Complete Your Wardrobe</span>
                    <h2 class="section-heading">You May Also Like</h2>
                </div>
                <a href="{{ route('storefront.home') }}#collection" class="btn btn-secondary btn-sm">Back to Catalogue</a>
            </div>
            <div class="products-grid">
                @foreach ($relatedProducts as $relatedProduct)
                    @php($relatedImage = $relatedProduct->images->first())
                    <article class="product-card">
                        <div class="product-media">
                            <a href="{{ route('storefront.products.show', ['product' => $relatedProduct->slug]) }}">
                                <img src="{{ $relatedImage ? Storage::disk('public')->url($relatedImage->path) : asset('ecommerce/assets/images/velvet-cutwork-plazo-wine.jpeg') }}" alt="{{ $relatedImage?->alt_text ?: $relatedProduct->name }}" loading="lazy">
                            </a>
                        </div>
                        <div class="product-meta"><span>{{ $relatedProduct->category->name }}</span></div>
                        <a href="{{ route('storefront.products.show', ['product' => $relatedProduct->slug]) }}" class="product-title">{{ $relatedProduct->name }}</a>
                        <div class="product-price">
                            <span>₹{{ number_format((float) $relatedProduct->price, 2) }}</span>
                            @if ((float) $relatedProduct->original_price > (float) $relatedProduct->price)
                                <span class="price-compare">₹{{ number_format((float) $relatedProduct->original_price, 2) }}</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection

@push('scripts')
<script>
    const previewVariants = {{ Illuminate\Support\Js::from($variantOptions) }};
    const previewSizes = {{ Illuminate\Support\Js::from($sizes) }};
    let selectedColour = {{ Illuminate\Support\Js::from($selectedVariant['colour'] ?? null) }};
    let selectedSize = {{ Illuminate\Support\Js::from($selectedVariant['size'] ?? null) }};
    const showExactAvailability = {{ Illuminate\Support\Js::from(! ($publicPreview ?? false)) }};

    function selectedPreviewVariant() {
        return previewVariants.find((variant) => (
            variant.colour === selectedColour && variant.size === selectedSize
        ));
    }

    function refreshVariantSelection() {
        document.querySelectorAll('[data-variant-colour]').forEach((button) => {
            button.classList.toggle('active', button.dataset.variantColour === selectedColour);
        });

        document.querySelectorAll('[data-variant-size]').forEach((button) => {
            const size = button.dataset.variantSize;
            const variant = previewVariants.find((option) => option.colour === selectedColour && option.size === size);
            button.disabled = !variant || variant.availableQuantity <= 0;
            button.classList.toggle('active', size === selectedSize);
            button.textContent = `${size}${variant && variant.availableQuantity <= 0 ? ' — Out of stock' : ''}`;
        });

        const variant = selectedPreviewVariant();
        const quantity = variant?.availableQuantity || 0;
        document.getElementById('selectedColour').textContent = selectedColour || '';
        document.getElementById('variantAvailabilityText').textContent = quantity > 0
            ? (showExactAvailability ? `${quantity} available across our boutiques` : 'In stock')
            : 'Currently out of stock';
        const summary = document.getElementById('selectedVariantSummary');
        if (summary) {
            summary.textContent = variant
                ? `Selected: ${variant.colour} · ${variant.size}`
                : 'This colour and size combination is unavailable.';
        }
    }

    document.querySelectorAll('[data-preview-image]').forEach((thumbnail) => {
        thumbnail.addEventListener('click', () => {
            document.querySelectorAll('[data-preview-image]').forEach((item) => item.classList.remove('active'));
            thumbnail.classList.add('active');

            const mainImage = document.getElementById('previewMainImage');
            mainImage.src = thumbnail.dataset.previewImage;
            mainImage.alt = thumbnail.dataset.previewAlt;
        });
    });

    document.querySelectorAll('[data-variant-colour]').forEach((option) => {
        option.addEventListener('click', () => {
            selectedColour = option.dataset.variantColour;
            const matchingVariants = previewVariants.filter((variant) => variant.colour === selectedColour);
            selectedSize = (matchingVariants.find((variant) => variant.availableQuantity > 0) || matchingVariants[0])?.size || null;
            refreshVariantSelection();
        });
    });

    document.querySelectorAll('[data-variant-size]').forEach((option) => {
        option.addEventListener('click', () => {
            selectedSize = option.dataset.variantSize;
            refreshVariantSelection();
        });
    });

    document.querySelectorAll('[data-quantity-change]').forEach((button) => {
        button.addEventListener('click', () => {
            const quantity = document.getElementById('previewQuantity');
            quantity.textContent = Math.max(1, Number(quantity.textContent) + Number(button.dataset.quantityChange));
        });
    });

    document.querySelectorAll('[data-preview-action]').forEach((button) => {
        button.addEventListener('click', () => {
            const variant = selectedPreviewVariant();
            const selection = variant ? `${variant.colour} · ${variant.size}` : 'Unavailable combination';
            showToast(`${selection} — product preview only; ordering will be connected later.`);
        });
    });

    refreshVariantSelection();
</script>
@endpush
