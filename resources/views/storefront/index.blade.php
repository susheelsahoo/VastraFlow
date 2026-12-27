@extends('layouts.storefront')

@section('title', 'GURNIWAZ — Handcrafted Ethnic Wear, Velvet Suits & Designer Couture')
@section('meta-description', 'Gurniwaz — Curated stitched and unstitched Indian ethnic wear, velvet suits, Pakistani phirans, Anarkalis, kaftan co-ord sets, and pure crepe ensembles.')

@section('content')
    <!-- Hero Section -->
    <section class="hero">
      <div class="container hero-grid">
        <div class="hero-content">
          <span class="hero-pill">
            <span class="hero-pill-dot"></span>
            New Boutique Arrivals
          </span>
          <h1 class="hero-title">Elegant Punjabi suits &amp; outfits for <em>every</em> occasion.</h1>
          <p class="hero-desc">
            Shop stitched Anarkalis, traditional salwar suits, warm winter velvet sets, and unstitched dress materials from Gurniwaz Boutique — crafted with care and delivered across India and worldwide.
          </p>
          <div class="hero-cta-group">
            <a href="{{ route('storefront.collections') }}" class="btn btn-primary">
              Shop New Arrivals
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
            <a href="{{ route('storefront.collections') }}" class="btn btn-secondary">Explore Collections</a>
          </div>

          <div class="hero-metrics">
            <div>
              <div class="metric-value">4.9 ★</div>
              <div class="metric-label">1,800+ Client Reviews</div>
            </div>
            <div>
              <div class="metric-value">Free Shipping</div>
              <div class="metric-label">On Prepaid Orders</div>
            </div>
            <div>
              <div class="metric-value">Custom Fit</div>
              <div class="metric-label">Stitched &amp; Unstitched</div>
            </div>
          </div>
        </div>

        @php
          $heroFeatured = $catalogue[0] ?? null;
        @endphp
        <div class="hero-visual">
          <div class="hero-image-frame">
            <img src="{{ asset('ecommerce/assets/images/corduroy-dress-camel.webp') }}" alt="Camel Embroidered Corduroy Midi Dress" decoding="async" fetchpriority="high">
          </div>
          <a href="{{ $heroFeatured['url'] ?? route('storefront.collections') }}" class="hero-floating-card">
            <img class="hero-floating-thumb" src="{{ $heroFeatured['image'] ?? asset('ecommerce/assets/images/punjabi-suit-royal-purple.webp') }}" alt="{{ $heroFeatured['name'] ?? 'Featured Gurniwaz Ensemble' }}" loading="lazy" decoding="async">
            <div>
              <div class="hero-floating-tag">Latest Article</div>
              <div class="hero-floating-title">{{ $heroFeatured['name'] ?? 'Gurniwaz Boutique Edit' }}</div>
              <div class="hero-floating-price">₹{{ number_format((float) ($heroFeatured['price'] ?? 3499), 0) }} • {{ $heroFeatured['categoryName'] ?? ($heroFeatured['category'] ?? 'Boutique Edit') }}</div>
            </div>
          </a>
        </div>
      </div>
    </section>

    <!-- Trust Pillars Strip -->
    <section class="trust-strip" aria-label="Storefront promises">
      <div class="container trust-grid">
        <div class="trust-item">
          <div class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
          </div>
          <div>
            <div class="trust-title">Free Prepaid Shipping</div>
            <div class="trust-sub">Complimentary across India over ₹2,999</div>
          </div>
        </div>
        <div class="trust-item">
          <div class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          </div>
          <div>
            <div class="trust-title">Pure Fabric Assurance</div>
            <div class="trust-sub">Micro-velvet, pure crepe &amp; mulmul</div>
          </div>
        </div>
        <div class="trust-item">
          <div class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
          </div>
          <div>
            <div class="trust-title">Worldwide Delivery</div>
            <div class="trust-sub">Express shipping to UK, US, UAE &amp; CA</div>
          </div>
        </div>
        <div class="trust-item">
          <div class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
          </div>
          <div>
            <div class="trust-title">Easy Size Exchanges</div>
            <div class="trust-sub">7-day boutique exchange guarantee</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Shop by Category -->
    <section class="section-pad">
      <div class="container">
        <div class="section-header-row category-section-header">
          <div>
            <span class="eyebrow">Shop By Category</span>
            <h2 class="section-heading">Signature Boutique Edits</h2>
          </div>
          <div class="category-carousel-actions">
            <div class="category-carousel-controls" aria-label="Browse categories">
              <button type="button" class="category-carousel-button" data-category-prev aria-label="Show previous categories">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
              </button>
              <button type="button" class="category-carousel-button" data-category-next aria-label="Show next categories">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
              </button>
            </div>
            <a href="{{ route('storefront.collections') }}" class="btn btn-secondary btn-sm">View All Collection</a>
          </div>
        </div>

        <div class="category-carousel" data-category-carousel role="region" aria-label="Shop by category" aria-roledescription="carousel">
          <div class="categories-grid" data-category-track>
            @forelse ($categories as $category)
              <a href="{{ route('storefront.collections.category', ['category' => $category['slug']]) }}" class="category-card" aria-roledescription="slide">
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
      </div>
    </section>

    <!-- Featured Products Catalog -->
    <section class="section-pad" id="collection" style="padding-top: 20px;">
      <div class="container">
        <div class="section-header-row">
          <div>
            <span class="eyebrow">Latest Articles</span>
            <h2 class="section-heading">Festive &amp; Winter Arrivals</h2>
          </div>
          <p class="section-subtitle">Handcrafted silhouettes in plush velvet, pure crepe, organza, and breathable cotton—tailored for weddings, festivities, and effortless elegance.</p>
        </div>

        <div class="catalog-controls">
          <div class="filter-tabs" role="tablist" aria-label="Filter products by category">
            <button class="filter-tab active" data-category="All" onclick="setCategoryFilter('All')">All Collection</button>
            @foreach ($categories as $category)
              @if ($category['productsCount'] > 0)
                <button class="filter-tab" data-category="{{ $category['name'] }}" onclick="setCategoryFilter(this.dataset.category)">{{ $category['name'] }}</button>
              @endif
            @endforeach
          </div>
        </div>

        <div class="products-grid" id="productsGrid">
          <!-- Populated dynamically by assets/js/store.js -->
        </div>

        <div class="latest-products-footer">
          <a href="{{ route('storefront.collections') }}" class="btn btn-secondary">View all styles</a>
        </div>
      </div>
    </section>

    <!-- Editorial Story Banner -->
    <section class="story-section" id="story">
      <div class="container story-grid">
        <div class="story-image-wrap">
          <img src="{{ asset('ecommerce/assets/images/embroidered-suit-ivory-maroon.webp') }}" alt="Ivory and Maroon Embroidered Suit crafted at Gurniwaz" loading="lazy" decoding="async">
        </div>
        <div class="story-content">
          <span class="eyebrow" style="color: var(--accent-gold);">House of Gurniwaz</span>
          <h2 class="section-heading">Heritage karigari, tailored for today.</h2>
          <p>
            Rooted in Punjab's rich textile artistry, every Gurniwaz ensemble brings together heirloom tilla, gotta-patti, and chikankari needlework with contemporary silhouettes. Whether you choose ready-to-wear stitched fits or generous 5-meter unstitched sets, each piece is finished by master karigars.
          </p>
          <div class="story-pillars">
            <div class="story-pillar">
              <h4>Hand-Embroidered Zari</h4>
              <p>Curated detailing by artisan clusters across Amritsar &amp; Lucknow.</p>
            </div>
            <div class="story-pillar">
              <h4>Custom Boutique Sizing</h4>
              <p>Available from XS to XXL plus bespoke semi-stitched ensembles.</p>
            </div>
          </div>
          <a href="{{ route('storefront.stitched-unstitched') }}" class="btn btn-outline-light">Explore Stitched &amp; Unstitched</a>
        </div>
      </div>
    </section>

    <!-- Shop the Look / Trousseau Bundle -->
    <section class="section-pad" id="lookbook">
      <div class="container">
        <div class="lookbook-box">
          <div>
            <span class="eyebrow">Bridal &amp; Festive Edit • Code GURNIWAZ10</span>
            <h2 class="section-heading" style="margin-top: 10px;">The Festive Trousseau Set</h2>
            <p style="color: var(--ink-secondary); margin-top: 10px;">
              Curate your wedding season wardrobe with our signature Asmaira Velvet Suit, Noorani Phiran with Potli, and Hoor Bridal Organza ensemble.
            </p>

            @php
              $trousseauItems = array_slice($catalogue, 0, 3);
              $trousseauTotal = array_sum(array_map(fn (array $item): float => (float) ($item['price'] ?? 0), $trousseauItems));
            @endphp
            <div class="lookbook-items">
              @foreach ($trousseauItems as $item)
                <a href="{{ $item['url'] }}" class="lookbook-item">
                  <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async">
                  <div class="lookbook-item-info">
                    <h4>{{ $item['name'] }}</h4>
                    <span>{{ $item['swatches'][0]['name'] ?? ($item['categoryName'] ?? 'Boutique Edit') }} • {{ $item['sizes'][0] ?? 'Standard' }}</span>
                  </div>
                  <span class="lookbook-item-price">₹{{ number_format((float) $item['price'], 0) }}</span>
                </a>
              @endforeach
            </div>

            <button class="btn btn-accent" onclick="addTrousseauBundle()">
              Add Trousseau Set to Bag — ₹{{ number_format($trousseauTotal, 0) }}
            </button>
          </div>

          <div class="lookbook-visual">
            <img src="{{ $catalogue[3]['image'] ?? asset('ecommerce/assets/images/winter-flared-dress-mocha.webp') }}" alt="{{ $catalogue[3]['name'] ?? 'Gurniwaz Festive Trousseau Edit' }}" loading="lazy" decoding="async">
          </div>
        </div>
      </div>
    </section>

    <!-- Press & Customer Reviews -->
    <section class="testimonials-section">
      <div class="container">
        <div class="press-strip" aria-label="Style highlights">
          <span class="press-name">VOGUE INDIA EDIT</span>
          <span class="press-name">HARPER'S BAZAAR</span>
          <span class="press-name">WEDMEGOOD</span>
          <span class="press-name">GRAZIA</span>
          <span class="press-name">ELLE DECOR</span>
        </div>

        <div class="reviews-grid">
          <article class="review-card">
            <div class="review-stars">★★★★★</div>
            <p class="review-quote">“Ordered the Asmaira Velvet Suit for a winter wedding in Chandigarh. The micro-velvet sheen and zari embroidery look far more expensive than the price.”</p>
            <div class="review-author">
              <strong>Simranjit Kaur</strong>
              <span>Verified Buyer • Chandigarh</span>
            </div>
          </article>
          <article class="review-card">
            <div class="review-stars">★★★★★</div>
            <p class="review-quote">“The Noorani Pakistani Phiran came with the cutest matching potli bag! Stitching finish was spotless and prepaid delivery reached Delhi in 2 days.”</p>
            <div class="review-author">
              <strong>Mehak Malhotra</strong>
              <span>Verified Buyer • New Delhi</span>
            </div>
          </article>
          <article class="review-card">
            <div class="review-stars">★★★★★</div>
            <p class="review-quote">“Ordered two unstitched pure crepe and cotton suits shipped to London—packed safely with generous fabric length for custom tailoring.”</p>
            <div class="review-author">
              <strong>Harpreet Gill</strong>
              <span>Verified Buyer • London, UK</span>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- Newsletter -->
    <section class="newsletter-section">
      <div class="container">
        <div class="newsletter-card">
          <span class="eyebrow">Join the Gurniwaz Circle</span>
          <h2 class="section-heading" style="margin-top: 8px;">Get Early Festive Drops &amp; 10% Off</h2>
          <p>Subscribe for new velvet &amp; unstitched suit launches, trunk show invites, and instant privilege code <strong>GURNIWAZ10</strong>.</p>
          <form class="newsletter-form" id="newsletterForm">
            <label for="newsletterEmail" class="sr-only">Email address</label>
            <input type="email" id="newsletterEmail" required placeholder="Enter your email address">
            <button type="submit" class="btn btn-primary">Subscribe</button>
          </form>
          <div class="newsletter-feedback" id="newsletterFeedback"></div>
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
