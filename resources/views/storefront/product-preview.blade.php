@extends('layouts.storefront')

@section('title', $product->name.' — Gurniwaz Boutique')
@section('meta-description', $product->description)
@section('main-class', 'container')

@php
    $primaryImage = $product->images->first();
    $primaryImageUrl = $primaryImage
        ? Storage::disk('public')->url($primaryImage->path)
        : asset('ecommerce/assets/images/velvet-cutwork-plazo-wine.webp');
    $videoUrl = $product->videoUrl();
    $mediaSlides = $product->images
        ->map(fn ($image): array => [
            'type' => 'image',
            'url' => Storage::disk('public')->url($image->path),
            'alt' => $image->alt_text ?: $product->name,
        ])
        ->values()
        ->all();
    if ($mediaSlides === []) {
        $mediaSlides[] = [
            'type' => 'image',
            'url' => $primaryImageUrl,
            'alt' => $product->name,
        ];
    }
    if ($videoUrl) {
        $mediaSlides[] = [
            'type' => 'video',
            'url' => $videoUrl,
            'poster' => $primaryImageUrl,
            'alt' => $product->name.' video',
        ];
    }
    $variantOptions = $product->variants->map(fn ($variant) => [
        'id' => $variant->id,
        'sku' => $variant->sku,
        'colour' => $variant->colour,
        'size' => $variant->size,
        'availableQuantity' => $variant->inventories->max(fn ($inventory) => $inventory->availableQuantity()) ?? 0,
        'totalAvailableQuantity' => ($publicPreview ?? false) ? null : $variant->inventories->sum(fn ($inventory) => $inventory->availableQuantity()),
        'storeAvailability' => ($publicPreview ?? false) ? [] : $variant->inventories->map(fn ($inventory) => [
            'store' => $inventory->store?->name ?? 'Store',
            'quantity' => $inventory->availableQuantity(),
        ])->values(),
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
        <a href="{{ route('storefront.products.show', ['slug' => $product->category->slug]) }}">{{ $product->category->name }}</a>
        <span>/</span>
        <span style="color: var(--ink-primary);">{{ $product->name }}</span>
    </nav>

    <section class="pdp-grid">
        <div class="pdp-gallery">
            <div class="pdp-main-img">
                <img id="previewMainImage" src="{{ $primaryImageUrl }}" alt="{{ $primaryImage?->alt_text ?: $product->name }}" decoding="async" fetchpriority="high">

                @if ($videoUrl)
                    <div class="pdp-video-stage" id="previewVideoStage" hidden>
                        <video id="previewMainVideo" preload="none" playsinline poster="{{ $primaryImageUrl }}">
                            <source src="{{ $videoUrl }}">
                        </video>
                        <button type="button" class="media-play-toggle" id="previewVideoToggle" aria-label="Play product video">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="7 4 20 12 7 20 7 4"/></svg>
                        </button>
                    </div>
                @endif

                @if (count($mediaSlides) > 1)
                    <button type="button" class="media-nav-btn media-nav-prev" id="previewMediaPrev" aria-label="Previous media">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button type="button" class="media-nav-btn media-nav-next" id="previewMediaNext" aria-label="Next media">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                    <span class="media-slide-pill" id="previewSlideIndicator">1 / {{ count($mediaSlides) }}</span>
                @endif
            </div>

            @if (count($mediaSlides) > 1)
                <div class="pdp-thumbnails" aria-label="Product media">
                    @foreach ($mediaSlides as $slide)
                        <button
                            type="button"
                            class="pdp-thumbnail @if ($loop->first) active @endif @if ($slide['type'] === 'video') pdp-thumbnail--video @endif"
                            data-slide-index="{{ $loop->index }}"
                            aria-label="{{ $slide['type'] === 'video' ? 'Play product video' : 'View product image '.($loop->index + 1) }}"
                        >
                            <img src="{{ $slide['type'] === 'video' ? $slide['poster'] : $slide['url'] }}" alt="{{ $slide['alt'] }}" loading="lazy" decoding="async">
                            @if ($slide['type'] === 'video')
                                <span class="pdp-thumb-video-badge" aria-hidden="true">▶ Video</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="pdp-gallery-guarantees" aria-label="Boutique assurances">
                <div class="pdp-guarantee-pill">
                    <span>✦</span>
                    <span>Authentic Craft</span>
                </div>
                <div class="pdp-guarantee-pill">
                    <span>✓</span>
                    <span>24h Dispatch</span>
                </div>
                <div class="pdp-guarantee-pill">
                    <span>↺</span>
                    <span>7-Day Exchange</span>
                </div>
            </div>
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
                <span id="variantAvailabilityText">{{ ($selectedVariant['availableQuantity'] ?? 0) > 0 ? (($publicPreview ?? false) ? 'Up to '.$selectedVariant['availableQuantity'].' available from one boutique' : $selectedVariant['totalAvailableQuantity'].' available across our boutiques') : 'Currently out of stock' }}</span>
            </div>

            <p style="color: var(--ink-secondary); line-height: 1.7;">{{ $product->description }}</p>

            @if ($colours->isNotEmpty() || $sizes->isNotEmpty())
                <div class="pdp-variants-card">
                    <div class="pdp-variants-row @if ($colours->isEmpty() || $sizes->isEmpty()) is-single @endif">
                        @if ($colours->isNotEmpty())
                            <div class="variant-group">
                                <div class="variant-group-header">
                                    <label>Shade / Colour</label>
                                    <span class="variant-selected-pill" id="selectedColour">{{ $selectedVariant['colour'] ?? '' }}</span>
                                </div>
                                <div class="variant-pills">
                                    @foreach ($colours as $colour)
                                        <button type="button" class="variant-pill variant-colour-chip @if ($colour === ($selectedVariant['colour'] ?? null)) active @endif" data-variant-colour="{{ $colour }}" aria-label="{{ $colour }}" title="{{ $colour }}">
                                            <span class="variant-colour-swatch" style="--variant-swatch: {{ $colourSwatch($colour) }}" aria-hidden="true"></span>
                                            <span>{{ $colour }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($sizes->isNotEmpty())
                            <div class="variant-group">
                                <div class="variant-group-header">
                                    <label>Size / Stitching</label>
                                    <span class="variant-selected-pill" id="selectedSizeLabel">{{ $selectedVariant['size'] ?? '' }}</span>
                                </div>
                                <div class="variant-pills">
                                    @foreach ($sizes as $size)
                                        @php($initialSizeVariant = $variantOptions->first(fn ($variant) => $variant['colour'] === ($selectedVariant['colour'] ?? null) && $variant['size'] === $size))
                                        <button
                                            type="button"
                                            class="variant-pill variant-size-chip @if ($size === ($selectedVariant['size'] ?? null)) active @endif"
                                            data-variant-size="{{ $size }}"
                                            @disabled(! $initialSizeVariant || $initialSizeVariant['availableQuantity'] <= 0)
                                        >{{ $size }}{{ $initialSizeVariant && $initialSizeVariant['availableQuantity'] <= 0 ? ' — Out of stock' : '' }}</button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($selectedVariant)
                        <div class="pdp-selection-bar">
                            <span id="selectedVariantSummary">Selected: {{ $selectedVariant['colour'] }} · {{ $selectedVariant['size'] }}</span>
                            <span class="pdp-selection-badge">Ready to dispatch</span>
                        </div>
                    @endif
                </div>
            @endif

            <div class="pdp-actions">
                <div class="qty-stepper" style="height: 48px; padding: 0 6px;">
                    <button type="button" data-quantity-change="-1" aria-label="Decrease quantity">−</button>
                    <span id="previewQuantity">1</span>
                    <button type="button" data-quantity-change="1" aria-label="Increase quantity">+</button>
                </div>
                <button type="button" class="btn btn-primary" data-preview-action="add">Add to Bag</button>
                <button type="button" class="btn btn-accent" data-preview-action="buy">Buy Now</button>
            </div>

            <div class="accordion-list">
                <details class="accordion-item">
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
                            <a href="{{ route('storefront.products.show', ['slug' => $relatedProduct->slug]) }}">
                                <img src="{{ $relatedImage ? Storage::disk('public')->url($relatedImage->path) : asset('ecommerce/assets/images/velvet-cutwork-plazo-wine.webp') }}" alt="{{ $relatedImage?->alt_text ?: $relatedProduct->name }}" loading="lazy" decoding="async">
                            </a>
                        </div>
                        <div class="product-card-body">
                            <div class="product-meta"><span>{{ $relatedProduct->category->name }}</span></div>
                            <a href="{{ route('storefront.products.show', ['slug' => $relatedProduct->slug]) }}" class="product-title">{{ $relatedProduct->name }}</a>
                            <div class="product-price">
                                <span>₹{{ number_format((float) $relatedProduct->price, 2) }}</span>
                                @if ((float) $relatedProduct->original_price > (float) $relatedProduct->price)
                                    <span class="price-compare">₹{{ number_format((float) $relatedProduct->original_price, 2) }}</span>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection

@if ($publicPreview ?? false)
@push('catalogue-data')
    <script>
        window.storefrontCatalog = {{ Illuminate\Support\Js::from([[
            'id' => (string) $product->getKey(),
            'slug' => $product->slug,
            'name' => $product->name,
            'category' => $product->classification->label(),
            'categoryName' => $product->category?->name ?? '',
            'price' => (float) $product->price,
            'image' => $primaryImageUrl,
            'swatches' => $colours->map(fn (string $colour): array => [
                'name' => $colour,
                'hex' => $colourSwatch($colour),
            ])->values()->all(),
            'sizes' => $sizes->values()->all(),
            'variants' => $variantOptions->values()->all(),
        ]]) }};
    </script>
@endpush
@endif

@push('scripts')
<script>
    const previewProductId = {{ Illuminate\Support\Js::from((string) $product->getKey()) }};
    const isPublicStorefront = {{ Illuminate\Support\Js::from((bool) ($publicPreview ?? false)) }};
    const previewCheckoutUrl = {{ Illuminate\Support\Js::from(route('storefront.checkout')) }};
    const previewVariants = {{ Illuminate\Support\Js::from($variantOptions) }};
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
        const quantityControl = document.getElementById('previewQuantity');
        const currentQuantity = Number(quantityControl.textContent) || 1;
        quantityControl.textContent = quantity > 0 ? Math.max(1, Math.min(currentQuantity, quantity, 20)) : '0';
        document.querySelectorAll('[data-quantity-change]').forEach((button) => {
            const delta = Number(button.dataset.quantityChange);
            button.disabled = quantity <= 0
                || (delta < 0 && Number(quantityControl.textContent) <= 1)
                || (delta > 0 && Number(quantityControl.textContent) >= Math.min(quantity, 20));
        });
        document.querySelectorAll('[data-preview-action]').forEach((button) => {
            button.disabled = quantity <= 0;
        });
        const selectedColourEl = document.getElementById('selectedColour');
        if (selectedColourEl) selectedColourEl.textContent = selectedColour || '';
        const selectedSizeEl = document.getElementById('selectedSizeLabel');
        if (selectedSizeEl) selectedSizeEl.textContent = selectedSize || '';
        document.getElementById('variantAvailabilityText').textContent = quantity > 0
            ? (showExactAvailability
                ? `${variant.totalAvailableQuantity} available across our boutiques · ${variant.storeAvailability.map((store) => `${store.store}: ${store.quantity}`).join(' · ')}`
                : `Up to ${quantity} available from one boutique`)
            : 'Currently out of stock';
        const summary = document.getElementById('selectedVariantSummary');
        if (summary) {
            summary.textContent = variant
                ? `Selected: ${variant.colour} · ${variant.size} · Up to ${quantity} from one boutique`
                : 'This colour and size combination is unavailable.';
        }
    }

    const previewMediaSlides = {{ Illuminate\Support\Js::from($mediaSlides) }};
    let activeSlideIndex = 0;
    let previewVideoSourcePendingReload = false;

    function syncVideoToggleUi(isPlaying) {
        const toggleBtn = document.getElementById('previewVideoToggle');
        if (!toggleBtn) return;
        toggleBtn.classList.toggle('is-playing', isPlaying);
    }

    function showMediaSlide(index) {
        if (!Array.isArray(previewMediaSlides) || previewMediaSlides.length === 0) return;

        activeSlideIndex = ((index % previewMediaSlides.length) + previewMediaSlides.length) % previewMediaSlides.length;
        const slide = previewMediaSlides[activeSlideIndex];
        const mainImage = document.getElementById('previewMainImage');
        const videoStage = document.getElementById('previewVideoStage');
        const mainVideo = document.getElementById('previewMainVideo');
        const indicator = document.getElementById('previewSlideIndicator');

        document.querySelectorAll('[data-slide-index]').forEach((thumb) => {
            thumb.classList.toggle('active', Number(thumb.dataset.slideIndex) === activeSlideIndex);
        });

        if (slide.type === 'video' && videoStage && mainVideo) {
            if (mainImage) mainImage.hidden = true;
            videoStage.hidden = false;
            if (previewVideoSourcePendingReload) {
                mainVideo.load();
                previewVideoSourcePendingReload = false;
            }
            syncVideoToggleUi(!mainVideo.paused && !mainVideo.ended);
            if (indicator) indicator.textContent = 'Video';
        } else {
            if (mainVideo && !mainVideo.paused) {
                mainVideo.pause();
            }
            if (videoStage) videoStage.hidden = true;
            if (mainImage) {
                mainImage.hidden = false;
                mainImage.src = slide.url;
                mainImage.alt = slide.alt || '';
            }
            if (indicator) indicator.textContent = `${activeSlideIndex + 1} / ${previewMediaSlides.length}`;
        }
    }

    document.querySelectorAll('[data-slide-index]').forEach((thumbnail) => {
        thumbnail.addEventListener('click', () => {
            showMediaSlide(Number(thumbnail.dataset.slideIndex));
        });
    });

    document.getElementById('previewMediaPrev')?.addEventListener('click', () => {
        showMediaSlide(activeSlideIndex - 1);
    });

    document.getElementById('previewMediaNext')?.addEventListener('click', () => {
        showMediaSlide(activeSlideIndex + 1);
    });

    const previewMainVideo = document.getElementById('previewMainVideo');
    const previewVideoToggle = document.getElementById('previewVideoToggle');

    if (previewMainVideo) {
        const videoSource = previewMainVideo.querySelector('source');
        if (videoSource?.src) {
            const sameOriginSrc = videoSource.src.replace(/^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?/, window.location.origin);
            if (sameOriginSrc !== videoSource.src) {
                videoSource.src = sameOriginSrc;
                previewVideoSourcePendingReload = true;
            }
        }
    }

    async function togglePreviewVideoPlayback() {
        if (!previewMainVideo) return;
        if (previewMainVideo.paused || previewMainVideo.ended) {
            try {
                await previewMainVideo.play();
            } catch (_) {
                previewMainVideo.muted = true;
                await previewMainVideo.play().catch(() => {});
            }
        } else {
            previewMainVideo.pause();
        }
    }

    previewVideoToggle?.addEventListener('click', (event) => {
        event.stopPropagation();
        togglePreviewVideoPlayback();
    });
    previewMainVideo?.addEventListener('click', togglePreviewVideoPlayback);
    previewMainVideo?.addEventListener('play', () => syncVideoToggleUi(true));
    previewMainVideo?.addEventListener('pause', () => syncVideoToggleUi(false));
    previewMainVideo?.addEventListener('ended', () => syncVideoToggleUi(false));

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
            const quantityControl = document.getElementById('previewQuantity');
            const availableQuantity = selectedPreviewVariant()?.availableQuantity || 0;
            const maximumQuantity = Math.min(availableQuantity, 20);
            quantityControl.textContent = maximumQuantity > 0
                ? Math.max(1, Math.min(maximumQuantity, Number(quantityControl.textContent) + Number(button.dataset.quantityChange)))
                : 0;
            refreshVariantSelection();
        });
    });

    document.querySelectorAll('[data-preview-action]').forEach((button) => {
        button.addEventListener('click', () => {
            const variant = selectedPreviewVariant();
            if (!isPublicStorefront) {
                const selection = variant ? `${variant.colour} · ${variant.size}` : 'Unavailable combination';
                showToast(`${selection} — product preview only; ordering will be connected later.`);
                return;
            }

            if (!variant || variant.availableQuantity <= 0) {
                showToast('This colour and size combination is currently out of stock.');
                return;
            }

            const qty = Math.max(1, Number(document.getElementById('previewQuantity')?.textContent) || 1);
            const actionType = button.dataset.previewAction;
            addToCart(previewProductId, `${variant.colour} · ${variant.size}`, qty, actionType !== 'buy');

            if (actionType === 'buy') {
                window.location.href = previewCheckoutUrl;
            }
        });
    });

    refreshVariantSelection();
</script>
@endpush
