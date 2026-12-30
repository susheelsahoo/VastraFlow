@extends('layouts.storefront')

@section('title', 'Ensemble Details — Gurniwaz')
@section('main-class', 'container')

@section('content')
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('storefront.home') }}">Home</a>
      <span>/</span>
      <a href="{{ route('storefront.home') }}#collection" id="pdpBreadcrumbCat">Collection</a>
      <span>/</span>
      <span id="pdpBreadcrumbName" style="color: var(--ink-primary);">Ensemble</span>
    </nav>

    <section class="pdp-grid">
      <div class="pdp-gallery">
        <div class="pdp-main-img">
          <img id="pdpImage" src="{{ asset('ecommerce/assets/images/velvet-cutwork-plazo-wine.webp') }}" alt="Gurniwaz couture photo" decoding="async" fetchpriority="high">
        </div>
      </div>

      <div class="pdp-info">
        <span class="eyebrow" id="pdpCategory">Stitched</span>
        <h1 class="pdp-title" id="pdpTitle">Asmaira Velvet Embroidered Suit</h1>

        <div class="pdp-price-row">
          <span id="pdpPrice">₹3,499</span>
          <span class="price-compare" id="pdpCompare"></span>
          <span class="product-rating" style="font-size: 0.88rem; margin-left: auto;" id="pdpRating">★ 4.9 (194 reviews)</span>
        </div>

        <div class="stock-pill">
          <span class="hero-pill-dot"></span>
          Ready to dispatch — Free shipping on prepaid orders
        </div>

        <p id="pdpDesc" style="color: var(--ink-secondary); line-height: 1.7;"></p>

        <div class="variant-group">
          <label>Shade / Color: <span id="pdpSelectedSwatchName" style="color: var(--ink-primary);"></span></label>
          <div class="variant-pills" id="pdpSwatches"></div>
        </div>

        <div class="variant-group">
          <label>Size / Stitching</label>
          <div class="variant-pills" id="pdpSizes"></div>
        </div>

        <div class="pdp-actions">
          <div class="qty-stepper" style="height: 48px; padding: 0 6px;">
            <button type="button" onclick="changePdpQty(-1)" aria-label="Decrease quantity">−</button>
            <span id="pdpQtyValue">1</span>
            <button type="button" onclick="changePdpQty(1)" aria-label="Increase quantity">+</button>
          </div>
          <button type="button" class="btn btn-primary" id="pdpAddBtn">Add to Bag</button>
          <button type="button" class="btn btn-accent" id="pdpBuyNowBtn">Buy Now</button>
        </div>

        <div class="accordion-list">
          <details class="accordion-item" open>
            <summary>Fabric &amp; Karigari</summary>
            <p id="pdpMaterials"></p>
          </details>
          <details class="accordion-item">
            <summary>Measurements &amp; Care</summary>
            <p id="pdpDimensions"></p>
          </details>
          <details class="accordion-item">
            <summary>Shipping &amp; 7-Day Exchanges</summary>
            <p id="pdpShipping"></p>
          </details>
        </div>
      </div>
    </section>

    <section class="section-pad" style="border-top: 1px solid var(--border-light); padding-top: 56px;">
      <div class="section-header-row">
        <div>
          <span class="eyebrow">Complete Your Wardrobe</span>
          <h2 class="section-heading">You May Also Like</h2>
        </div>
        <a href="{{ route('storefront.home') }}#collection" class="btn btn-secondary btn-sm">Back to Catalog</a>
      </div>
      <div class="products-grid" id="relatedGrid"></div>
    </section>
@endsection

@push('scripts')
<script>
    let pdpQty = 1;
    let pdpSwatch = '';
    let pdpSize = '';
    let activeProduct = null;

    function changePdpQty(delta) {
      pdpQty = Math.max(1, pdpQty + delta);
      document.getElementById('pdpQtyValue').textContent = pdpQty;
    }

    function hydrateProductPage() {
      const params = new URLSearchParams(window.location.search);
      const id = params.get('id') || CATALOG[0].id;
      activeProduct = CATALOG.find(p => p.id === id) || CATALOG[0];

      document.title = `${activeProduct.name} — Gurniwaz`;
      document.getElementById('pdpBreadcrumbCat').textContent = activeProduct.category;
      document.getElementById('pdpBreadcrumbName').textContent = activeProduct.name;
      document.getElementById('pdpImage').src = activeProduct.image;
      document.getElementById('pdpImage').alt = activeProduct.name;
      document.getElementById('pdpCategory').textContent = activeProduct.category;
      document.getElementById('pdpTitle').textContent = activeProduct.name;
      document.getElementById('pdpPrice').textContent = formatPrice(activeProduct.price);
      document.getElementById('pdpCompare').textContent = activeProduct.compareAt ? formatPrice(activeProduct.compareAt) : '';
      document.getElementById('pdpRating').textContent = `★ ${activeProduct.rating} (${activeProduct.reviews} reviews)`;
      document.getElementById('pdpDesc').textContent = activeProduct.description;
      document.getElementById('pdpMaterials').textContent = activeProduct.materials;
      document.getElementById('pdpDimensions').textContent = activeProduct.dimensions;
      document.getElementById('pdpShipping').textContent = activeProduct.shipping;

      pdpSwatch = activeProduct.swatches[0].name;
      pdpSize = activeProduct.sizes[0];
      document.getElementById('pdpSelectedSwatchName').textContent = pdpSwatch;

      const swWrap = document.getElementById('pdpSwatches');
      swWrap.innerHTML = activeProduct.swatches.map((s, i) => `
        <button type="button" class="variant-pill ${i === 0 ? 'active' : ''}">${s.name}</button>
      `).join('');
      swWrap.querySelectorAll('button').forEach((btn, i) => {
        btn.onclick = () => {
          swWrap.querySelectorAll('button').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          pdpSwatch = activeProduct.swatches[i].name;
          document.getElementById('pdpSelectedSwatchName').textContent = pdpSwatch;
        };
      });

      const szWrap = document.getElementById('pdpSizes');
      szWrap.innerHTML = activeProduct.sizes.map((sz, i) => `
        <button type="button" class="variant-pill ${i === 0 ? 'active' : ''}">${sz}</button>
      `).join('');
      szWrap.querySelectorAll('button').forEach((btn, i) => {
        btn.onclick = () => {
          szWrap.querySelectorAll('button').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          pdpSize = activeProduct.sizes[i];
        };
      });

      document.getElementById('pdpAddBtn').onclick = () => {
        addToCart(activeProduct.id, `${pdpSwatch} • ${pdpSize}`, pdpQty, true);
      };
      document.getElementById('pdpBuyNowBtn').onclick = () => {
        addToCart(activeProduct.id, `${pdpSwatch} • ${pdpSize}`, pdpQty, false);
        window.location.href = '{{ route('storefront.checkout') }}';
      };

      const related = CATALOG.filter(p => p.id !== activeProduct.id).slice(0, 4);
      document.getElementById('relatedGrid').innerHTML = related.map(prod => {
        const prodUrl = escapeHTML(prod.url || `product.html?id=${encodeURIComponent(prod.id)}`);
        return `
        <article class="product-card">
          <div class="product-media">
            <a href="${prodUrl}">
              <img src="${escapeHTML(prod.image)}" alt="${escapeHTML(prod.name)}" loading="lazy" decoding="async">
            </a>
            <div class="product-hover-actions">
              <button class="quick-add-btn" onclick="addToCart('${escapeHTML(prod.id)}')">+ Quick Add</button>
            </div>
          </div>
          <div class="product-meta">
            <span>${escapeHTML(prod.categoryName || prod.category)}</span>
            ${prod.reviews ? `<span class="product-rating">★ ${escapeHTML(prod.rating)}</span>` : ''}
          </div>
          <a href="${prodUrl}" class="product-title">${escapeHTML(prod.name)}</a>
          <div class="product-price"><span>${formatPrice(prod.price)}</span></div>
        </article>
      `;
      }).join('');
    }

    document.addEventListener('DOMContentLoaded', hydrateProductPage);
</script>
@endpush

@if (! empty($catalogue))
@push('catalogue-data')
<script>
    window.storefrontCatalog = {{ Illuminate\Support\Js::from($catalogue) }};
</script>
@endpush
@endif
