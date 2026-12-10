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
            Winter Festive &amp; Velvet Couture
          </span>
          <h1 class="hero-title">Graceful weaves for <em>timeless</em> celebrations.</h1>
          <p class="hero-desc">
            Discover bespoke stitched Anarkalis, embroidered Pakistani phirans, plush micro-velvet suits, and artisanal unstitched fabrics crafted for modern heritage wardrobes.
          </p>
          <div class="hero-cta-group">
            <a href="#collection" class="btn btn-primary">
              Shop New Arrivals
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
            <a href="#lookbook" class="btn btn-secondary">Explore Trousseau Edit</a>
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

        <div class="hero-visual">
          <div class="hero-image-frame">
            <img src="assets/images/hero-gurniwaz.svg" alt="Gurniwaz royal maroon velvet embroidered Anarkali displayed beneath a sandstone arch with brass lantern and potli">
          </div>
          <a href="product.html?id=asmaira-velvet-suit" class="hero-floating-card">
            <img class="hero-floating-thumb" src="assets/images/gurniwaz-velvet-suit.svg" alt="Asmaira Velvet Embroidered Suit">
            <div>
              <div class="hero-floating-tag">Latest Article</div>
              <div class="hero-floating-title">Asmaira Velvet Suit</div>
              <div class="hero-floating-price">₹3,499 • Zari &amp; Organza Dupatta</div>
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
        <div class="section-header-row">
          <div>
            <span class="eyebrow">Shop By Category</span>
            <h2 class="section-heading">Signature Boutique Edits</h2>
          </div>
          <a href="#collection" class="btn btn-secondary btn-sm" onclick="setCategoryFilter('All')">View All Collection</a>
        </div>

        <div class="categories-grid">
          <a href="#collection" class="category-card" onclick="setCategoryFilter('Stitched')">
            <img src="assets/images/gurniwaz-velvet-suit.svg" alt="Stitched Velvet Suits and Anarkalis">
            <div class="category-card-body">
              <div>
                <div class="category-card-count">Dresses • Anarkali</div>
                <div class="category-card-name">Stitched Couture</div>
              </div>
              <span class="category-arrow">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
              </span>
            </div>
          </a>

          <a href="#collection" class="category-card" onclick="setCategoryFilter('Unstitched Suits')">
            <img src="assets/images/gurniwaz-knitted-suit.svg" alt="Unstitched Cotton, Crepe and Knitted Suits">
            <div class="category-card-body">
              <div>
                <div class="category-card-count">Crepe • Cotton • Knitted</div>
                <div class="category-card-name">Unstitched Suits</div>
              </div>
              <span class="category-arrow">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
              </span>
            </div>
          </a>

          <a href="#collection" class="category-card" onclick="setCategoryFilter('Pakistani Collection')">
            <img src="assets/images/gurniwaz-phiran-potli.svg" alt="Pakistani Phiran and Festive Suit Collection">
            <div class="category-card-body">
              <div>
                <div class="category-card-count">Phiran • Potli Sets</div>
                <div class="category-card-name">Pakistani Collection</div>
              </div>
              <span class="category-arrow">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
              </span>
            </div>
          </a>

          <a href="#collection" class="category-card" onclick="setCategoryFilter('Co-ord Sets')">
            <img src="assets/images/gurniwaz-kaftan-coord.svg" alt="Kaftans and Woolen Co-ord Sets">
            <div class="category-card-body">
              <div>
                <div class="category-card-count">Kaftans • Lounge Luxe</div>
                <div class="category-card-name">Co-ord Sets</div>
              </div>
              <span class="category-arrow">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
              </span>
            </div>
          </a>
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
            <button class="filter-tab" data-category="Stitched" onclick="setCategoryFilter('Stitched')">Stitched</button>
            <button class="filter-tab" data-category="Unstitched Suits" onclick="setCategoryFilter('Unstitched Suits')">Unstitched Suits</button>
            <button class="filter-tab" data-category="Pakistani Collection" onclick="setCategoryFilter('Pakistani Collection')">Pakistani Collection</button>
            <button class="filter-tab" data-category="Co-ord Sets" onclick="setCategoryFilter('Co-ord Sets')">Co-ord Sets</button>
          </div>

          <div class="sort-wrap">
            <label for="catalogSort">Sort by</label>
            <select id="catalogSort" class="sort-select">
              <option value="featured">Featured</option>
              <option value="price-asc">Price: Low to High</option>
              <option value="price-desc">Price: High to Low</option>
              <option value="rating">Most Reviewed</option>
            </select>
          </div>
        </div>

        <div class="products-grid" id="productsGrid">
          <!-- Populated dynamically by assets/js/store.js -->
        </div>
      </div>
    </section>

    <!-- Editorial Story Banner -->
    <section class="story-section" id="story">
      <div class="container story-grid">
        <div class="story-image-wrap">
          <img src="assets/images/story-gurniwaz.svg" alt="Zari embroidery hoop and rich silk velvet bolts at the Gurniwaz atelier">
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
          <a href="#collection" class="btn btn-outline-light">Explore Stitched &amp; Unstitched</a>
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

            <div class="lookbook-items">
              <a href="product.html?id=asmaira-velvet-suit" class="lookbook-item">
                <img src="assets/images/gurniwaz-velvet-suit.svg" alt="Asmaira Velvet Suit">
                <div class="lookbook-item-info">
                  <h4>Asmaira Velvet Embroidered Suit</h4>
                  <span>Royal Maroon • Stitched M</span>
                </div>
                <span class="lookbook-item-price">₹3,499</span>
              </a>
              <a href="product.html?id=noorani-phiran-potli" class="lookbook-item">
                <img src="assets/images/gurniwaz-phiran-potli.svg" alt="Noorani Pakistani Phiran">
                <div class="lookbook-item-info">
                  <h4>Noorani Pakistani Phiran &amp; Potli</h4>
                  <span>Emerald Zari • Includes Potli</span>
                </div>
                <span class="lookbook-item-price">₹3,999</span>
              </a>
              <a href="product.html?id=hoor-bridal-organza" class="lookbook-item">
                <img src="assets/images/gurniwaz-organza-suit.svg" alt="Hoor Bridal Organza">
                <div class="lookbook-item-info">
                  <h4>Hoor Semi-Stitched Bridal Organza</h4>
                  <span>Sindoor Rust • Gotta-Patti Work</span>
                </div>
                <span class="lookbook-item-price">₹4,899</span>
              </a>
            </div>

            <button class="btn btn-accent" onclick="addTrousseauBundle()">
              Add Trousseau Set to Bag — ₹12,397
            </button>
          </div>

          <div class="lookbook-visual">
            <img src="assets/images/lookbook-gurniwaz.svg" alt="Gurniwaz Festive Trousseau Set with velvet kurta, dupatta, potli, and bangles">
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
<div class="modal-overlay" id="quickViewModal" onclick="if(event.target === this) closeQuickView()">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="qvTitle">
      <button class="modal-close" onclick="closeQuickView()" aria-label="Close quick view">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
      <div class="modal-media">
        <img id="qvImage" src="" alt="">
      </div>
      <div class="modal-body">
        <span class="eyebrow" id="qvCategory"></span>
        <h2 id="qvTitle"></h2>
        <div class="product-price" id="qvPrice" style="font-size: 1.2rem;"></div>
        <p id="qvDesc" style="color: var(--ink-secondary); font-size: 0.92rem; line-height: 1.65;"></p>

        <div class="variant-group">
          <label>Shade / Color</label>
          <div class="variant-pills" id="qvSwatches"></div>
        </div>
        <div class="variant-group">
          <label>Size / Stitching</label>
          <div class="variant-pills" id="qvSizes"></div>
        </div>

        <div style="display:flex; gap: 10px; margin-top: 8px;">
          <button class="btn btn-primary" style="flex:1;" id="qvAddBtn">Add to Bag</button>
          <a href="#" id="qvFullLink" class="btn btn-secondary">Full Details</a>
        </div>
      </div>
    </div>
  </div>
@endpush
