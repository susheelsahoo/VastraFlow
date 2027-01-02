/* ==========================================================================
   GURNIWAZ — Ethnic Couture & Designer Storefront State
   ========================================================================== */

function escapeHTML(value) {
  return String(value ?? '').replace(/[&<>"']/g, character => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
  })[character]);
}

function debounce(fn, wait = 250) {
  let timerId = null;
  const debounced = (...args) => {
    window.clearTimeout(timerId);
    timerId = window.setTimeout(() => {
      timerId = null;
      fn(...args);
    }, wait);
  };
  debounced.cancel = () => {
    if (timerId !== null) {
      window.clearTimeout(timerId);
      timerId = null;
    }
  };
  return debounced;
}

const CATALOG = window.storefrontCatalog || [
  {
    id: 'asmaira-velvet-suit',
    name: 'Asmaira Velvet Embroidered Suit',
    category: 'Stitched',
    price: 3499,
    compareAt: 4200,
    badge: 'Bestseller',
    badgeType: 'default',
    rating: 4.9,
    reviews: 194,
    image: '/ecommerce/assets/images/velvet-cutwork-plazo-wine.webp',
    swatches: [
      { name: 'Royal Maroon', hex: '#7A1F2B' },
      { name: 'Deep Emerald', hex: '#1F4D3E' },
      { name: 'Midnight Plum', hex: '#4E2A4F' }
    ],
    sizes: ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
    description: 'Plush micro-velvet stitched 3-piece kurta set accented with antique gold zari neckline embroidery and a sheer organza scalloped dupatta.',
    materials: '9000-grade micro-silk velvet kurta & trousers with pure tissue-organza zari-bordered dupatta.',
    dimensions: 'Kurta length 45" • Bottom 38" • Dupatta 2.4m • Dry clean only.',
    shipping: 'Free shipping on prepaid orders across India. Dispatches within 24 hours from our Ludhiana & Delhi studio.'
  },
  {
    id: 'noorani-phiran-potli',
    name: 'Noorani Pakistani Phiran & Potli',
    category: 'Pakistani Collection',
    price: 3999,
    compareAt: 4600,
    badge: 'New Arrival',
    badgeType: 'new',
    rating: 4.9,
    reviews: 128,
    image: '/ecommerce/assets/images/punjabi-suit-royal-purple.webp',
    swatches: [
      { name: 'Emerald Zari', hex: '#1F4D3E' },
      { name: 'Wine Velvet', hex: '#6B1824' }
    ],
    sizes: ['S', 'M', 'L', 'XL', 'Custom Fit'],
    description: 'Relaxed Kashmiri-inspired Pakistani phiran silhouette with intricate resham and tilla work, paired with a complimentary matching embroidered potli bag.',
    materials: 'Heavyweight viscose georgette with pure silk-cotton lining and hand-beaded potli pouch.',
    dimensions: 'Relaxed festive drape • Kurta length 46" • Includes embroidered potli clutch.',
    shipping: 'Complimentary prepaid express delivery + easy 7-day size exchange.'
  },
  {
    id: 'meher-crepe-anarkali',
    name: 'Meher Pure Crepe Anarkali',
    category: 'Stitched',
    price: 4499,
    compareAt: null,
    badge: 'Signature',
    badgeType: 'default',
    rating: 5.0,
    reviews: 162,
    image: '/ecommerce/assets/images/embroidered-suit-ivory-maroon.webp',
    swatches: [
      { name: 'Peacock Slate', hex: '#2B4C65' },
      { name: 'Sindoor Maroon', hex: '#7A1F2B' },
      { name: 'Champagne Gold', hex: '#C49A45' }
    ],
    sizes: ['XS', 'S', 'M', 'L', 'XL'],
    description: 'Graceful 16-kali flared Anarkali tailored in fluid pure crepe silk, finished with antique gotta-patti hem detailing and an airy organza dupatta.',
    materials: '100% pure viscose crepe with breathable mulmul lining and hand-finished zari lace.',
    dimensions: 'Floor-skimming 52" flare • Model is 5\'6" wearing size S.',
    shipping: 'Ready to ship in 24 hours with bespoke protective garment sleeve.'
  },
  {
    id: 'aarina-kaftan-coord',
    name: 'Aarina Woolen Kaftaan Co-ord Set',
    category: 'Co-ord Sets',
    price: 3299,
    compareAt: 3750,
    badge: 'Winter Edit',
    badgeType: 'sale',
    rating: 4.8,
    reviews: 89,
    image: '/ecommerce/assets/images/corduroy-belted-dress-rust.webp',
    swatches: [
      { name: 'Rust Terracotta', hex: '#9E522B' },
      { name: 'Charcoal Black', hex: '#262322' },
      { name: 'Olive Moss', hex: '#4B5E4D' }
    ],
    sizes: ['S/M', 'L/XL', 'XXL'],
    description: 'Effortless winter-luxe kaftan tunic paired with straight tailored trousers. Crafted in soft woven wool-blend jacquard with gold border trim.',
    materials: 'Fine brushed pashmina-wool blend (warm, non-itch soft handfeel).',
    dimensions: 'Free-flowing kaftan upper • Elasticated comfort-waist trousers (39").',
    shipping: 'Free prepaid shipping across India & worldwide express DHL available.'
  },
  {
    id: 'zoya-knitted-suit',
    name: 'Zoya Knitted Winter Fabric Suit',
    category: 'Unstitched Suits',
    price: 4299,
    compareAt: 4899,
    badge: 'Save ₹600',
    badgeType: 'sale',
    rating: 4.9,
    reviews: 141,
    image: '/ecommerce/assets/images/winter-suit-grey-47037.webp',
    swatches: [
      { name: 'Mulberry Plum', hex: '#634257' },
      { name: 'Warm Sand', hex: '#C9B396' }
    ],
    sizes: ['Unstitched 3-Piece (5m)'],
    description: 'Premium unstitched 3-piece winter knitted jacquard suit fabric complete with woven zari border shawl and matching warm bottom fabric.',
    materials: 'Heavyweight winter knitted wool-silk jacquard (Shirt 2.5m, Bottom 2.5m, Shawl 2.3m).',
    dimensions: 'Generous unstitched yardage suitable for tailoring up to 4XL.',
    shipping: 'Ships in Gurniwaz signature keepsake box within 24 hours.'
  },
  {
    id: 'ruhani-cotton-chikankari',
    name: 'Ruhani Cotton Chikankari Suit',
    category: 'Unstitched Suits',
    price: 2799,
    compareAt: null,
    badge: 'New Arrival',
    badgeType: 'new',
    rating: 4.9,
    reviews: 218,
    image: '/ecommerce/assets/images/punjabi-suit-yellow-teal.webp',
    swatches: [
      { name: 'Sage Mist', hex: '#6E8574' },
      { name: 'Ivory Cream', hex: '#EAE2D4' },
      { name: 'Dusty Rose', hex: '#B98386' }
    ],
    sizes: ['Unstitched 3-Piece', 'Stitched (S–XL)'],
    description: 'Breathable heritage Lucknowi-inspired floral chikankari on pure mulmul cotton with a featherlight Kota Doria embroidered dupatta.',
    materials: '100% combed pure cotton kurta & salwar, hand-finished Kota Doria dupatta.',
    dimensions: 'Kurta 2.5m • Bottom 2.5m • Dupatta 2.35m.',
    shipping: 'Complimentary cotton storage pouch included.'
  },
  {
    id: 'saira-velvet-dress',
    name: 'Saira Velvet Dress with Handbag',
    category: 'Stitched',
    price: 3199,
    compareAt: null,
    badge: 'Party Edit',
    badgeType: 'default',
    rating: 4.8,
    reviews: 74,
    image: '/ecommerce/assets/images/winter-flared-dress-mocha.webp',
    swatches: [
      { name: 'Aubergine Plum', hex: '#4E2A4F' },
      { name: 'Crimson Wine', hex: '#7A1F2B' }
    ],
    sizes: ['XS', 'S', 'M', 'L', 'XL'],
    description: 'Contemporary Indo-western belted velvet midi dress sculpted with a zari waist belt and accompanied by a matching structured velvet handbag.',
    materials: 'Stretch silk-velvet shell, soft satin inner lining, brass-clasp structured mini handbag.',
    dimensions: 'Dress length 46" • Bag 20 cm × 15 cm.',
    shipping: 'Includes complimentary matching velvet evening handbag.'
  },
  {
    id: 'hoor-bridal-organza',
    name: 'Hoor Semi-Stitched Bridal Organza',
    category: 'Unstitched Suits',
    price: 4899,
    compareAt: 5600,
    badge: 'Trousseau',
    badgeType: 'sale',
    rating: 5.0,
    reviews: 103,
    image: '/ecommerce/assets/images/velvet-lehenga-choli-maroon.webp',
    swatches: [
      { name: 'Sindoor Rust', hex: '#B85D43' },
      { name: 'Rani Pink', hex: '#9E2A5B' }
    ],
    sizes: ['Semi-Stitched (Up to 46" Bust)'],
    description: 'Opulent semi-stitched festive organza ensemble hand-embellished with scalloped gotta-patti, mirror accents, satin inner, and potli.',
    materials: 'Pure silk-organza kurta, pure shantoon bottom & lining, scalloped embroidered dupatta.',
    dimensions: 'Pre-embroidered bodice & flared panels ready for final custom tailoring.',
    shipping: 'Priority insured courier delivery included.'
  }
];

const CURRENCIES = {
  INR: { symbol: '₹', rate: 1 }
};

const StoreState = {
  cart: JSON.parse(localStorage.getItem('gurniwaz_cart') || '[]'),
  wishlist: JSON.parse(localStorage.getItem('gurniwaz_wishlist') || '[]'),
  currency: 'INR',
  promo: localStorage.getItem('gurniwaz_promo') || '',
  promoDiscount: Number(localStorage.getItem('gurniwaz_promo_discount') || 0),
  activeCategory: 'All',
  styleFilter: 'All',
  onlySale: false,
  onlyVideo: false,
  sortBy: 'featured',
  searchQuery: '',
  minPrice: null,
  maxPrice: null
};

let promoValidationSignature = '';
let promoValidationRequest = 0;

function saveState() {
  localStorage.setItem('gurniwaz_cart', JSON.stringify(StoreState.cart));
  localStorage.setItem('gurniwaz_wishlist', JSON.stringify(StoreState.wishlist));
  localStorage.setItem('gurniwaz_promo', StoreState.promo);
  localStorage.setItem('gurniwaz_promo_discount', String(StoreState.promoDiscount));
}

function formatPrice(inrAmount) {
  const cfg = CURRENCIES[StoreState.currency] || CURRENCIES.INR;
  const converted = Math.round(inrAmount * cfg.rate);
  return `${cfg.symbol}${converted.toLocaleString('en-IN')}`;
}

function showToast(message) {
  let toast = document.getElementById('toastNotification');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toastNotification';
    toast.className = 'toast';
    document.body.appendChild(toast);
  }
  toast.textContent = message;
  toast.classList.add('show');
  clearTimeout(window.__toastTimer);
  window.__toastTimer = setTimeout(() => {
    toast.classList.remove('show');
  }, 2600);
}

function addToCart(productId, variantText = null, qty = 1, openDrawer = true) {
  const prod = CATALOG.find(p => p.id === productId);
  if (!prod) return;
  const [colour, size] = variantText?.split(/\s+[•·]\s+/) || [];
  const selectedVariant = variantText
    ? prod.variants?.find(variant => variant.colour === colour && variant.size === size)
    : prod.variants?.find(variant => variant.availableQuantity > 0) || prod.variants?.[0];
  const chosenVariant = variantText || (selectedVariant ? `${selectedVariant.colour} • ${selectedVariant.size}` : '');
  const maxQuantity = Math.min(20, Number(selectedVariant?.availableQuantity || 0));
  if (!selectedVariant || maxQuantity === 0) {
    showToast('This size and colour are currently out of stock.');
    return;
  }

  const existing = StoreState.cart.find(item => item.id === productId && item.variant === chosenVariant);
  const currentQuantity = Number(existing?.qty || 0);
  const requestedQuantity = Math.max(1, Number(qty) || 1);
  const addedQuantity = Math.min(requestedQuantity, maxQuantity - currentQuantity);
  if (addedQuantity <= 0) {
    showToast(`Only ${maxQuantity} can be fulfilled from one boutique.`);
    return;
  }

  if (existing) {
    existing.qty += addedQuantity;
  } else {
    StoreState.cart.push({
      id: prod.id,
      url: prod.url || '',
      name: prod.name,
      price: prod.price,
      image: prod.image,
      variant: chosenVariant,
      variantId: selectedVariant?.id,
      qty: addedQuantity
    });
  }
  saveState();
  updateBadges();
  renderCartDrawer();
  showToast(addedQuantity < requestedQuantity
    ? `Only ${maxQuantity} can be fulfilled from one boutique.`
    : `Added "${prod.name}" to your bag`);
  if (openDrawer) openCartDrawer();
}

function updateCartQty(index, delta) {
  if (!StoreState.cart[index]) return;
  const item = StoreState.cart[index];
  const product = CATALOG.find(candidate => candidate.id === item.id);
  const variant = product?.variants?.find(candidate => String(candidate.id) === String(item.variantId));
  const maxQuantity = Math.min(20, Number(variant?.availableQuantity || 0));
  if (delta > 0 && item.qty >= maxQuantity) {
    showToast(`Only ${maxQuantity} can be fulfilled from one boutique.`);
    return;
  }
  item.qty = Math.min(maxQuantity, item.qty + delta);
  if (StoreState.cart[index].qty <= 0) {
    StoreState.cart.splice(index, 1);
  }
  saveState();
  updateBadges();
  renderCartDrawer();
  if (typeof renderCheckoutSummary === 'function') renderCheckoutSummary();
}

function reconcileKnownCartStock() {
  let wasAdjusted = false;
  let urlBackfilled = false;
  StoreState.cart = StoreState.cart.flatMap(item => {
    const product = CATALOG.find(candidate => String(candidate.id) === String(item.id));
    if (product?.url && !item.url) {
      item.url = product.url;
      urlBackfilled = true;
    }
    if (!product?.variants?.length) return [item];

    const [colour, size] = String(item.variant || '').split(/\s+[•·]\s+/);
    const variant = product.variants.find(candidate => String(candidate.id) === String(item.variantId))
      || product.variants.find(candidate => candidate.colour === colour && candidate.size === size);
    if (!variant) return [item];

    const maxQuantity = Math.min(20, Number(variant.availableQuantity || 0));
    if (maxQuantity === 0) {
      wasAdjusted = true;
      return [];
    }

    if (Number(item.qty) > maxQuantity) {
      item.qty = maxQuantity;
      item.variantId = variant.id;
      wasAdjusted = true;
    }

    return [item];
  });

  if (wasAdjusted || urlBackfilled) {
    saveState();
  }
  if (wasAdjusted) {
    showToast('Your bag was updated to match available stock.');
  }
}

function removeFromCart(index) {
  StoreState.cart.splice(index, 1);
  saveState();
  updateBadges();
  renderCartDrawer();
  if (typeof renderCheckoutSummary === 'function') renderCheckoutSummary();
}

function setCartQty(index, nextQty) {
  const item = StoreState.cart[index];
  if (!item) return;

  const product = CATALOG.find(candidate => String(candidate.id) === String(item.id));
  const variant = product?.variants?.find(candidate => String(candidate.id) === String(item.variantId));
  const maxQuantity = Math.max(1, Math.min(20, Number(variant?.availableQuantity || item.qty || 1)));
  item.qty = Math.max(1, Math.min(maxQuantity, Number(nextQty) || 1));
  saveState();
  updateBadges();
  renderCartDrawer();
  if (typeof renderCheckoutSummary === 'function') renderCheckoutSummary();
}

function moveCartItemToWishlist(index) {
  const item = StoreState.cart[index];
  if (!item) return;

  const idStr = String(item.id);
  if (!StoreState.wishlist.includes(idStr)) {
    StoreState.wishlist.push(idStr);
  }
  StoreState.cart.splice(index, 1);
  saveState();
  updateBadges();
  renderCartDrawer();
  if (typeof renderCheckoutSummary === 'function') renderCheckoutSummary();
  showToast(`Moved "${item.name}" to your wishlist`);
}

function toggleWishlist(productId) {
  const idx = StoreState.wishlist.indexOf(productId);
  const prod = CATALOG.find(p => p.id === productId);
  if (idx >= 0) {
    StoreState.wishlist.splice(idx, 1);
    showToast(`Removed "${prod?.name || 'article'}" from saved`);
  } else {
    StoreState.wishlist.push(productId);
    showToast(`Saved "${prod?.name || 'article'}" to wishlist`);
  }
  saveState();
  updateBadges();
  if (document.getElementById('productsGrid')) renderCatalog();
}

function getCartTotals() {
  const subtotal = StoreState.cart.reduce((sum, item) => sum + item.price * item.qty, 0);
  const discount = Math.min(subtotal, Number(StoreState.promoDiscount || 0));
  const afterDiscount = Math.max(0, subtotal - discount);
  const shipping = 0;
  return { subtotal, discount, shipping, total: afterDiscount + shipping };
}

function updateBadges() {
  const totalQty = StoreState.cart.reduce((s, i) => s + i.qty, 0);
  document.querySelectorAll('[data-cart-count]').forEach(el => {
    el.textContent = totalQty;
  });
  const wishCount = StoreState.wishlist.length;
  document.querySelectorAll('[data-wishlist-count]').forEach(el => {
    el.textContent = wishCount;
    el.classList.toggle('empty', wishCount === 0);
  });
}

function getCheckoutPageUrl() {
  return document.querySelector('[data-checkout-url]')?.dataset.checkoutUrl || '/storefront/checkout.html';
}

function openCartDrawer() {
  if (document.getElementById('checkoutItems')) {
    document.getElementById('checkoutItems')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    return;
  }

  window.location.href = getCheckoutPageUrl();
}

function closeCartDrawer() {
  document.getElementById('cartDrawerBackdrop')?.classList.remove('open');
  document.getElementById('cartDrawer')?.classList.remove('open');
}

function renderCartDrawer() {
  const body = document.getElementById('cartDrawerBody');
  const footer = document.getElementById('cartDrawerFooter');
  if (!body || !footer) return;

  const { subtotal, discount, shipping, total } = getCartTotals();

  if (StoreState.cart.length === 0) {
    body.innerHTML = `
      <div class="cart-empty">
        <h4>Your bag is empty</h4>
        <p>Explore our stitched velvet suits, Pakistani phirans, Anarkalis, and unstitched festive ensembles.</p>
      </div>
    `;
    footer.style.display = 'none';
    return;
  }

  footer.style.display = 'block';
  body.innerHTML = StoreState.cart.map((item, idx) => {
    const catalogMatch = CATALOG.find(product => String(product.id) === String(item.id));
    const itemUrl = item.url || catalogMatch?.url || `product.html?id=${encodeURIComponent(item.id)}`;
    const variantMax = Math.min(20, Number(catalogMatch?.variants?.find(variant => String(variant.id) === String(item.variantId))?.availableQuantity || 0));
    return `
    <div class="cart-item">
      <a href="${escapeHTML(itemUrl)}" class="cart-item-media-link" aria-label="${escapeHTML(item.name)}">
        <img src="${escapeHTML(item.image)}" alt="${escapeHTML(item.name)}" loading="lazy" decoding="async">
      </a>
      <div class="cart-item-details">
        <div>
          <div class="cart-item-top">
            <a href="${escapeHTML(itemUrl)}" class="cart-item-title">${escapeHTML(item.name)}</a>
            <button class="cart-item-remove" onclick="removeFromCart(${idx})">Remove</button>
          </div>
          <div class="cart-item-variant">${escapeHTML(item.variant)}</div>
        </div>
        <div class="cart-item-bottom">
          <div class="qty-stepper">
            <button aria-label="Decrease quantity" onclick="updateCartQty(${idx}, -1)" ${item.qty <= 1 ? 'disabled' : ''}>−</button>
            <span>${item.qty}</span>
            <button aria-label="Increase quantity" onclick="updateCartQty(${idx}, 1)" ${item.qty >= variantMax ? 'disabled' : ''}>+</button>
          </div>
          <strong>${formatPrice(item.price * item.qty)}</strong>
        </div>
      </div>
    </div>
  `;
  }).join('');

  document.getElementById('drawerSubtotal').textContent = formatPrice(subtotal);
  const discRow = document.getElementById('drawerDiscountRow');
  if (discount > 0 && discRow) {
    discRow.style.display = 'flex';
    document.getElementById('drawerDiscount').textContent = `−${formatPrice(discount)}`;
  } else if (discRow) {
    discRow.style.display = 'none';
  }
  document.getElementById('drawerShipping').textContent = shipping === 0 ? 'Free' : formatPrice(shipping);
  document.getElementById('drawerTotal').textContent = formatPrice(total);
  const discountLabel = document.getElementById('drawerDiscountLabel');
  if (discountLabel) discountLabel.textContent = `Promo (${StoreState.promo})`;

  if (StoreState.promo) {
    refreshAppliedPromo();
  }
}

async function applyPromoCode(inputId = 'drawerPromoInput') {
  const input = document.getElementById(inputId) || document.getElementById('checkoutPromoInput') || document.getElementById('drawerPromoInput');
  if (!input) return;
  const code = input.value.trim().toUpperCase();
  const drawerInput = document.getElementById('drawerPromoInput');
  const checkoutInput = document.getElementById('checkoutPromoInput');
  if (!code) {
    clearPromoCode();
    return;
  }

  StoreState.promo = code;
  StoreState.promoDiscount = 0;
  if (drawerInput) drawerInput.value = code;
  if (checkoutInput) checkoutInput.value = code;
  saveState();
  await refreshAppliedPromo(true);
}

function clearPromoCode() {
  StoreState.promo = '';
  StoreState.promoDiscount = 0;
  promoValidationSignature = '';
  saveState();

  const drawerInput = document.getElementById('drawerPromoInput');
  const checkoutInput = document.getElementById('checkoutPromoInput');
  const drawerStatus = document.getElementById('drawerPromoStatus');
  const checkoutStatus = document.getElementById('checkoutPromoStatus');
  if (drawerInput) drawerInput.value = '';
  if (checkoutInput) checkoutInput.value = '';
  if (drawerStatus) drawerStatus.textContent = '';
  if (checkoutStatus) {
    checkoutStatus.textContent = '';
    checkoutStatus.className = 'fc-coupon-status';
  }
  renderCartDrawer();
  if (typeof renderCheckoutSummary === 'function') renderCheckoutSummary();
}

async function refreshAppliedPromo(force = false) {
  if (!StoreState.promo || StoreState.cart.length === 0) return;

  const drawerInput = document.getElementById('drawerPromoInput');
  const checkoutInput = document.getElementById('checkoutPromoInput');
  const drawerStatus = document.getElementById('drawerPromoStatus');
  const checkoutStatus = document.getElementById('checkoutPromoStatus');
  const validateUrl = checkoutInput?.dataset.validateUrl || drawerInput?.dataset.validateUrl || '/checkout/coupon/validate';
  const signature = JSON.stringify([
    StoreState.promo,
    document.getElementById('email')?.value.trim().toLowerCase() || '',
    document.getElementById('phone')?.value.trim() || '',
    StoreState.cart.map(item => [item.id, item.variantId || item.variant || '', item.qty]),
  ]);
  if (!force && signature === promoValidationSignature) return;

  promoValidationSignature = signature;
  const requestId = ++promoValidationRequest;
  StoreState.promoDiscount = 0;
  saveState();
  if (drawerStatus) drawerStatus.textContent = 'Checking promo code…';
  if (checkoutStatus) {
    checkoutStatus.textContent = 'Checking coupon code…';
    checkoutStatus.className = 'fc-coupon-status';
  }
  renderCartDrawer();
  if (typeof renderCheckoutSummary === 'function') renderCheckoutSummary();

  try {
    const response = await fetch(validateUrl, {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
      },
      credentials: 'same-origin',
      body: JSON.stringify({
        code: StoreState.promo,
        email: document.getElementById('email')?.value.trim() || null,
        phone: document.getElementById('phone')?.value.trim() || null,
        cart: StoreState.cart.map(item => ({ id: item.id, qty: item.qty })),
      }),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      const firstError = Object.values(data.errors || {}).flat()[0];
      throw new Error(firstError || 'This promo code could not be applied.');
    }
    if (requestId !== promoValidationRequest || signature !== JSON.stringify([
      StoreState.promo,
      document.getElementById('email')?.value.trim().toLowerCase() || '',
      document.getElementById('phone')?.value.trim() || '',
      StoreState.cart.map(item => [item.id, item.variantId || item.variant || '', item.qty]),
    ])) return;

    StoreState.promo = data.code;
    StoreState.promoDiscount = Number(data.discount_amount || 0);
    saveState();
    if (drawerInput && drawerInput.value.trim() === '') drawerInput.value = StoreState.promo;
    if (checkoutInput && checkoutInput.value.trim() === '') checkoutInput.value = StoreState.promo;
    const msg = StoreState.promoDiscount > 0
      ? `Coupon ${StoreState.promo} applied — saved ${formatPrice(StoreState.promoDiscount)}.`
      : `Coupon ${StoreState.promo} applied.`;
    if (drawerStatus) drawerStatus.textContent = msg;
    if (checkoutStatus) {
      checkoutStatus.textContent = msg;
      checkoutStatus.className = 'fc-coupon-status is-success';
    }
  } catch (error) {
    if (requestId !== promoValidationRequest) return;
    StoreState.promo = '';
    StoreState.promoDiscount = 0;
    promoValidationSignature = '';
    saveState();
    if (drawerInput) drawerInput.value = '';
    if (checkoutInput) checkoutInput.value = '';
    if (drawerStatus) drawerStatus.textContent = error.message;
    if (checkoutStatus) {
      checkoutStatus.textContent = error.message;
      checkoutStatus.className = 'fc-coupon-status is-error';
    }
  }

  renderCartDrawer();
  if (typeof renderCheckoutSummary === 'function') renderCheckoutSummary();
}

/* ==========================================================================
   Storefront Catalog & Quick View (index.html)
   ========================================================================== */
function matchesSearchQuery(product, normalizedQuery) {
  if (!normalizedQuery) return true;

  return (product.name || '').toLowerCase().includes(normalizedQuery)
    || (product.category || '').toLowerCase().includes(normalizedQuery)
    || (product.categoryName || '').toLowerCase().includes(normalizedQuery)
    || (Array.isArray(product.collections) && product.collections.some(c => c.toLowerCase().includes(normalizedQuery)))
    || (product.description || '').toLowerCase().includes(normalizedQuery);
}

function getFilteredProducts() {
  const effectiveMin = StoreState.minPrice !== null && StoreState.maxPrice !== null
    ? Math.min(StoreState.minPrice, StoreState.maxPrice)
    : StoreState.minPrice;
  const effectiveMax = StoreState.minPrice !== null && StoreState.maxPrice !== null
    ? Math.max(StoreState.minPrice, StoreState.maxPrice)
    : StoreState.maxPrice;

  let list = CATALOG.filter(p => {
    const selectedCollectionCategories = window.storefrontCollectionCategoryNamesByName?.[StoreState.activeCategory]
      || (window.storefrontSelectedCollection === StoreState.activeCategory
        ? window.storefrontCollectionCategoryNames
        : []);
    const matchesSelectedCollectionCategories = Array.isArray(selectedCollectionCategories)
      && selectedCollectionCategories.includes(p.categoryName);
    const matchCat = StoreState.activeCategory === 'All'
      || p.category === StoreState.activeCategory
      || p.categoryName === StoreState.activeCategory
      || (StoreState.activeCategory === 'Unstitched Suits' && p.category === 'Unstitched')
      || (Array.isArray(p.collections) && p.collections.includes(StoreState.activeCategory))
      || matchesSelectedCollectionCategories;
    const matchStyle = StoreState.styleFilter === 'All'
      || p.category === StoreState.styleFilter;
    const q = StoreState.searchQuery.trim().toLowerCase();
    const matchSearch = matchesSearchQuery(p, q);
    const matchMinPrice = effectiveMin === null || p.price >= effectiveMin;
    const matchMaxPrice = effectiveMax === null || p.price <= effectiveMax;
    const matchSale = !StoreState.onlySale || (Boolean(p.compareAt) && p.compareAt > p.price);
    const matchVideo = !StoreState.onlyVideo || Boolean(p.video);
    return matchCat && matchStyle && matchSearch && matchMinPrice && matchMaxPrice && matchSale && matchVideo;
  });

  if (StoreState.sortBy === 'featured') {
    list = [...list].sort((a, b) => (a.featuredOrder ?? 0) - (b.featuredOrder ?? 0));
  } else if (StoreState.sortBy === 'price-asc') {
    list = [...list].sort((a, b) => (a.price - b.price) || a.name.localeCompare(b.name, undefined, { sensitivity: 'base' }));
  } else if (StoreState.sortBy === 'price-desc') {
    list = [...list].sort((a, b) => (b.price - a.price) || a.name.localeCompare(b.name, undefined, { sensitivity: 'base' }));
  } else if (StoreState.sortBy === 'best-selling') {
    list = [...list].sort((a, b) => (
      (b.salesCount || 0) - (a.salesCount || 0)
      || (b.publishedAt || 0) - (a.publishedAt || 0)
    ));
  } else if (StoreState.sortBy === 'relevant') {
    list = [...list].sort((a, b) => (
      (b.salesCount || 0) - (a.salesCount || 0)
      || ((b.compareAt && b.compareAt > b.price ? 1 : 0) - (a.compareAt && a.compareAt > a.price ? 1 : 0))
      || (b.publishedAt || 0) - (a.publishedAt || 0)
    ));
  } else if (StoreState.sortBy === 'name-asc') {
    list = [...list].sort((a, b) => a.name.localeCompare(b.name, undefined, { sensitivity: 'base' }));
  } else if (StoreState.sortBy === 'name-desc') {
    list = [...list].sort((a, b) => b.name.localeCompare(a.name, undefined, { sensitivity: 'base' }));
  } else if (StoreState.sortBy === 'date-asc') {
    list = [...list].sort((a, b) => ((a.publishedAt || 0) - (b.publishedAt || 0)) || (Number(a.id) - Number(b.id)));
  } else if (StoreState.sortBy === 'date-desc') {
    list = [...list].sort((a, b) => ((b.publishedAt || 0) - (a.publishedAt || 0)) || (Number(b.id) - Number(a.id)));
  }
  return list;
}

function updateCatalogFilterUI() {
  const hasActiveFilter = (
    (StoreState.activeCategory && StoreState.activeCategory !== 'All')
    || (StoreState.styleFilter && StoreState.styleFilter !== 'All')
    || StoreState.minPrice !== null
    || StoreState.maxPrice !== null
    || StoreState.onlySale
    || StoreState.onlyVideo
    || StoreState.searchQuery.trim() !== ''
  );

  const resetBtn = document.getElementById('clearFiltersSidebarBtn');
  if (resetBtn) {
    resetBtn.hidden = !hasActiveFilter;
  }
}

function renderCatalog() {
  const grid = document.getElementById('productsGrid');
  if (!grid) return;

  const items = getFilteredProducts();
  updateCatalogFilterUI();

  if (items.length === 0) {
    grid.innerHTML = `
      <div style="grid-column: 1 / -1; text-align:center; padding: 54px 20px; background: var(--bg-surface); border: 1px solid var(--border-light); border-radius: var(--radius-lg); color: var(--ink-muted);">
        <h3 style="font-family: var(--font-display); font-size: 1.9rem; color: var(--ink-primary); margin-bottom: 8px;">No matching ensembles found</h3>
        <p style="margin-bottom: 18px;">Try widening your price range or clearing a few filters.</p>
        <button type="button" class="btn btn-primary btn-sm" onclick="resetCatalogFilters()">Reset all filters</button>
      </div>
    `;
    return;
  }

  grid.innerHTML = items.map(prod => {
    const saved = StoreState.wishlist.includes(prod.id);
    const hasSale = Boolean(prod.compareAt) && prod.compareAt > prod.price;
    const discountPct = hasSale ? Math.round(((prod.compareAt - prod.price) / prod.compareAt) * 100) : 0;
    const badgeLabel = prod.badge || (discountPct > 0 ? `-${discountPct}%` : '');
    const badgeClass = prod.badgeType === 'sale' || (!prod.badge && discountPct > 0)
      ? 'sale'
      : prod.badgeType === 'new'
        ? 'new'
        : '';
    const productUrl = prod.url || `product.html?id=${encodeURIComponent(prod.id)}`;
    return `
      <article class="product-card" data-id="${prod.id}">
        <div class="product-media">
          ${(badgeLabel || prod.video) ? `
            <div class="product-badge-stack">
              ${badgeLabel ? `<span class="product-badge ${badgeClass}">${escapeHTML(badgeLabel)}</span>` : ''}
              ${prod.video ? '<span class="product-badge video">Video</span>' : ''}
            </div>
          ` : ''}
          <button class="wishlist-btn ${saved ? 'saved' : ''}" aria-label="Save ${escapeHTML(prod.name)}" onclick="toggleWishlist('${prod.id}')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          </button>
          <a href="${escapeHTML(productUrl)}">
            <img src="${escapeHTML(prod.image)}" alt="${escapeHTML(prod.name)}" loading="lazy" decoding="async">
          </a>
        </div>
        <div class="product-card-body">
          <div class="product-meta">
              <span>${escapeHTML(prod.categoryName || prod.category)}</span>
              ${prod.reviews ? `<span class="product-rating">★ ${escapeHTML(prod.rating)} (${escapeHTML(prod.reviews)})</span>` : ''}
          </div>
          <a href="${escapeHTML(productUrl)}" class="product-title">${escapeHTML(prod.name)}</a>
          <div class="product-bottom-row">
            <div class="product-price">
              <span>${formatPrice(prod.price)}</span>
              ${hasSale ? `<span class="price-compare">${formatPrice(prod.compareAt)}</span>` : ''}
            </div>
            <div class="swatch-row" aria-label="Color options">
              ${prod.swatches.map((sw, i) => `
                <button type="button" class="swatch-dot ${i === 0 ? 'active' : ''}" title="${escapeHTML(sw.name)}" aria-label="${escapeHTML(sw.name)}" style="background-color:${escapeHTML(sw.hex)}" onclick="selectCardSwatch(this)"></button>
              `).join('')}
            </div>
          </div>
          <div class="product-card-actions">
            <button type="button" class="quick-add-btn" onclick="addToCart('${prod.id}')">+ Quick Add</button>
            <button type="button" class="quick-view-btn" onclick="openQuickView('${prod.id}')">Quick View</button>
          </div>
        </div>
      </article>
    `;
  }).join('');
}

function selectCardSwatch(btn) {
  const row = btn.closest('.swatch-row');
  if (!row) return;
  row.querySelectorAll('.swatch-dot').forEach(dot => dot.classList.remove('active'));
  btn.classList.add('active');
}

function setCategoryFilter(cat) {
  StoreState.activeCategory = cat;
  document.querySelectorAll('.filter-tab').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.category === cat);
  });
  renderCatalog();
}

function setStyleFilter(style) {
  StoreState.styleFilter = style;
  document.querySelectorAll('.style-filter-pill').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.style === style);
  });
  renderCatalog();
}

function syncPricePresetButtons() {
  document.querySelectorAll('.price-preset-btn').forEach(btn => {
    const btnMin = btn.dataset.priceMin === '' ? null : Number(btn.dataset.priceMin);
    const btnMax = btn.dataset.priceMax === '' ? null : Number(btn.dataset.priceMax);
    const isMatch = (StoreState.minPrice !== null || StoreState.maxPrice !== null)
      && StoreState.minPrice === btnMin
      && StoreState.maxPrice === btnMax;
    btn.classList.toggle('active', isMatch);
  });
}

function applyPricePreset(minVal, maxVal) {
  const priceMinInput = document.getElementById('priceMin');
  const priceMaxInput = document.getElementById('priceMax');
  StoreState.minPrice = minVal === null || minVal === '' ? null : Number(minVal);
  StoreState.maxPrice = maxVal === null || maxVal === '' ? null : Number(maxVal);
  if (priceMinInput) priceMinInput.value = StoreState.minPrice === null ? '' : String(StoreState.minPrice);
  if (priceMaxInput) priceMaxInput.value = StoreState.maxPrice === null ? '' : String(StoreState.maxPrice);
  syncPricePresetButtons();
  renderCatalog();
}

function toggleHighlightFilter(key, checked) {
  if (key === 'onlySale') {
    StoreState.onlySale = Boolean(checked);
    const box = document.getElementById('filterOnSale');
    if (box) box.checked = StoreState.onlySale;
  } else if (key === 'onlyVideo') {
    StoreState.onlyVideo = Boolean(checked);
    const box = document.getElementById('filterWithVideo');
    if (box) box.checked = StoreState.onlyVideo;
  }
  renderCatalog();
}

function clearCatalogSearch() {
  StoreState.searchQuery = '';
  const searchInput = document.getElementById('catalogSearchInput');
  const sidebarSearchInput = document.getElementById('catalogSidebarSearch');
  if (searchInput) searchInput.value = '';
  if (sidebarSearchInput) sidebarSearchInput.value = '';
  renderCatalog();
}

function resetCatalogFilters() {
  StoreState.activeCategory = 'All';
  StoreState.styleFilter = 'All';
  StoreState.onlySale = false;
  StoreState.onlyVideo = false;
  StoreState.searchQuery = '';
  StoreState.minPrice = null;
  StoreState.maxPrice = null;

  document.querySelectorAll('.filter-tab').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.category === 'All');
  });
  document.querySelectorAll('.style-filter-pill').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.style === 'All');
  });

  const priceMinInput = document.getElementById('priceMin');
  const priceMaxInput = document.getElementById('priceMax');
  const saleCheckbox = document.getElementById('filterOnSale');
  const videoCheckbox = document.getElementById('filterWithVideo');
  const searchInput = document.getElementById('catalogSearchInput');
  const sidebarSearchInput = document.getElementById('catalogSidebarSearch');

  if (priceMinInput) priceMinInput.value = '';
  if (priceMaxInput) priceMaxInput.value = '';
  if (saleCheckbox) saleCheckbox.checked = false;
  if (videoCheckbox) videoCheckbox.checked = false;
  if (searchInput) searchInput.value = '';
  if (sidebarSearchInput) sidebarSearchInput.value = '';
  syncPricePresetButtons();
  renderCatalog();
}

let qvSlides = [];
let qvSlideIndex = 0;

function sameOriginMediaUrl(url) {
  if (!url) return '';
  return String(url).replace(/^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?/, window.location.origin);
}

function syncQuickViewVideoToggle(isPlaying) {
  const toggleBtn = document.getElementById('qvVideoToggle');
  if (!toggleBtn) return;
  toggleBtn.classList.toggle('is-playing', isPlaying);
}

function renderQuickViewSlide(index) {
  if (!qvSlides.length) return;
  qvSlideIndex = ((index % qvSlides.length) + qvSlides.length) % qvSlides.length;

  const slide = qvSlides[qvSlideIndex];
  const imgEl = document.getElementById('qvImage');
  const videoStage = document.getElementById('qvVideoStage');
  const videoEl = document.getElementById('qvVideo');
  const pill = document.getElementById('qvSlideIndicator');

  if (slide.type === 'video' && videoStage && videoEl) {
    if (imgEl) imgEl.hidden = true;
    videoStage.hidden = false;
    const resolvedUrl = sameOriginMediaUrl(slide.url);
    const resolvedPoster = sameOriginMediaUrl(slide.poster || '');
    if (videoEl.getAttribute('src') !== resolvedUrl) {
      videoEl.preload = 'metadata';
      videoEl.src = resolvedUrl;
      videoEl.poster = resolvedPoster;
      videoEl.load();
    }
    syncQuickViewVideoToggle(!videoEl.paused && !videoEl.ended);
    if (pill) {
      pill.textContent = 'Video';
      pill.hidden = qvSlides.length <= 1;
    }
  } else {
    if (videoEl && !videoEl.paused) videoEl.pause();
    if (videoStage) videoStage.hidden = true;
    if (imgEl) {
      imgEl.hidden = false;
      imgEl.src = sameOriginMediaUrl(slide.url);
      imgEl.alt = slide.alt || '';
    }
    if (pill) {
      pill.textContent = `${qvSlideIndex + 1} / ${qvSlides.length}`;
      pill.hidden = qvSlides.length <= 1;
    }
  }
}

async function toggleQuickViewVideo() {
  const videoEl = document.getElementById('qvVideo');
  if (!videoEl) return;
  if (videoEl.paused || videoEl.ended) {
    try {
      await videoEl.play();
    } catch (_) {
      videoEl.muted = true;
      await videoEl.play().catch(() => {});
    }
  } else {
    videoEl.pause();
  }
}

function openQuickView(productId) {
  const prod = CATALOG.find(p => p.id === productId);
  const modal = document.getElementById('quickViewModal');
  if (!prod || !modal) return;

  let selectedSwatch = prod.swatches?.[0]?.name || '';
  let selectedSize = prod.sizes?.[0] || '';
  let qty = 1;

  const images = Array.isArray(prod.gallery) && prod.gallery.length ? prod.gallery : [prod.image];
  qvSlides = images.filter(Boolean).map((url) => ({ type: 'image', url, alt: prod.name }));
  if (prod.video) {
    qvSlides.push({ type: 'video', url: prod.video, poster: prod.image, alt: `${prod.name} video` });
  }

  const videoEl = document.getElementById('qvVideo');
  if (videoEl) {
    videoEl.pause();
    videoEl.removeAttribute('src');
  }

  const prevBtn = document.getElementById('qvMediaPrev');
  const nextBtn = document.getElementById('qvMediaNext');
  if (prevBtn) {
    prevBtn.hidden = qvSlides.length <= 1;
    prevBtn.onclick = () => renderQuickViewSlide(qvSlideIndex - 1);
  }
  if (nextBtn) {
    nextBtn.hidden = qvSlides.length <= 1;
    nextBtn.onclick = () => renderQuickViewSlide(qvSlideIndex + 1);
  }

  const videoToggle = document.getElementById('qvVideoToggle');
  if (videoToggle) {
    videoToggle.onclick = (event) => {
      event.stopPropagation();
      toggleQuickViewVideo();
    };
  }
  if (videoEl) {
    videoEl.onclick = toggleQuickViewVideo;
    videoEl.onplay = () => syncQuickViewVideoToggle(true);
    videoEl.onpause = () => syncQuickViewVideoToggle(false);
    videoEl.onended = () => syncQuickViewVideoToggle(false);
  }

  renderQuickViewSlide(0);

  document.getElementById('qvCategory').textContent = prod.categoryName || prod.category;
  document.getElementById('qvTitle').textContent = prod.name;
  document.getElementById('qvPrice').innerHTML = `${formatPrice(prod.price)} ${prod.compareAt ? `<span class="price-compare">${formatPrice(prod.compareAt)}</span>` : ''}`;
  document.getElementById('qvDesc').textContent = prod.description;
  document.getElementById('qvFullLink').href = prod.url || `product.html?id=${encodeURIComponent(prod.id)}`;

  const swatchWrap = document.getElementById('qvSwatches');
  document.getElementById('qvSelectedColour').textContent = selectedSwatch;
  swatchWrap.innerHTML = (prod.swatches || []).map((s, i) => `
    <button type="button" class="variant-pill variant-colour-pill ${i === 0 ? 'active' : ''}" aria-label="${escapeHTML(s.name)}" title="${escapeHTML(s.name)}">
      <span class="variant-colour-swatch" style="--variant-swatch: ${escapeHTML(s.hex)}" aria-hidden="true"></span>
    </button>
  `).join('');
  swatchWrap.querySelectorAll('button').forEach((b, i) => {
    b.onclick = () => {
      swatchWrap.querySelectorAll('button').forEach(x => x.classList.remove('active'));
      b.classList.add('active');
      selectedSwatch = prod.swatches[i].name;
      document.getElementById('qvSelectedColour').textContent = selectedSwatch;
    };
  });

  const sizeWrap = document.getElementById('qvSizes');
  sizeWrap.innerHTML = (prod.sizes || []).map((sz, i) => `
    <button type="button" class="variant-pill ${i === 0 ? 'active' : ''}">${escapeHTML(sz)}</button>
  `).join('');
  sizeWrap.querySelectorAll('button').forEach((b, i) => {
    b.onclick = () => {
      sizeWrap.querySelectorAll('button').forEach(x => x.classList.remove('active'));
      b.classList.add('active');
      selectedSize = prod.sizes[i];
    };
  });

  const addBtn = document.getElementById('qvAddBtn');
  addBtn.onclick = () => {
    addToCart(prod.id, `${selectedSwatch} • ${selectedSize}`, qty, true);
    closeQuickView();
  };

  modal.classList.add('open');
}

function closeQuickView() {
  const videoEl = document.getElementById('qvVideo');
  if (videoEl && !videoEl.paused) videoEl.pause();
  document.getElementById('quickViewModal')?.classList.remove('open');
}

function addTrousseauBundle() {
  const bundleItems = CATALOG.slice(0, 3);
  if (bundleItems.length === 0) return;

  bundleItems.forEach((prod, index) => {
    const swatch = prod.swatches?.[0]?.name || 'Standard';
    const size = prod.sizes?.[0] || 'Standard';
    addToCart(prod.id, `${swatch} • ${size}`, 1, index === bundleItems.length - 1);
  });
  showToast(`Added ${bundleItems.length}-piece curated edit to bag!`);
}

/* ==========================================================================
   Shared Page Initialization
   ========================================================================== */
document.addEventListener('DOMContentLoaded', () => {
  reconcileKnownCartStock();
  updateBadges();
  renderCartDrawer();

  const categoryCarousel = document.querySelector('[data-category-carousel]');
  const categoryTrack = categoryCarousel?.querySelector('[data-category-track]');
  const categorySection = categoryCarousel?.closest('section') || document;
  const previousCategories = categorySection.querySelector('[data-category-prev]');
  const nextCategories = categorySection.querySelector('[data-category-next]');

  if (categoryCarousel && categoryTrack && previousCategories && nextCategories) {
    const updateCategoryControls = () => {
      const maxScroll = categoryTrack.scrollWidth - categoryTrack.clientWidth;
      previousCategories.disabled = categoryTrack.scrollLeft <= 1;
      nextCategories.disabled = maxScroll <= 1 || categoryTrack.scrollLeft >= maxScroll - 1;
    };

    previousCategories.addEventListener('click', () => {
      categoryTrack.scrollBy({ left: -categoryTrack.clientWidth, behavior: 'smooth' });
    });
    nextCategories.addEventListener('click', () => {
      categoryTrack.scrollBy({ left: categoryTrack.clientWidth, behavior: 'smooth' });
    });
    categoryTrack.addEventListener('scroll', updateCategoryControls, { passive: true });
    window.addEventListener('resize', updateCategoryControls);
    updateCategoryControls();
  }

  // Sticky Header Scroll Elevation
  const header = document.querySelector('.site-header');
  window.addEventListener('scroll', () => {
    if (header) header.classList.toggle('scrolled', window.scrollY > 12);
  });

  // Mobile Nav Toggle & Auto-Close
  const mobileBtn = document.getElementById('mobileMenuBtn');
  const navLinks = document.getElementById('mainNavLinks');
  const MENU_OPEN_ICON = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
  const MENU_CLOSED_ICON = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>';

  function setMobileMenu(isOpen) {
    if (!navLinks || !mobileBtn) return;
    navLinks.classList.toggle('mobile-open', isOpen);
    mobileBtn.setAttribute('aria-expanded', String(isOpen));
    mobileBtn.innerHTML = isOpen ? MENU_OPEN_ICON : MENU_CLOSED_ICON;
  }

  mobileBtn?.addEventListener('click', e => {
    e.stopPropagation();
    const isOpen = !navLinks?.classList.contains('mobile-open');
    setMobileMenu(isOpen);
  });

  navLinks?.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', () => setMobileMenu(false));
  });

  document.addEventListener('click', e => {
    if (navLinks?.classList.contains('mobile-open') && header && !header.contains(e.target)) {
      setMobileMenu(false);
    }
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      setMobileMenu(false);
      closeCartDrawer();
      closeQuickView();
      document.getElementById('searchBarPanel')?.classList.remove('open');
      const resultsEl = document.getElementById('headerSearchResults');
      if (resultsEl) resultsEl.hidden = true;
    }
  });

  // Search Toggle, Live Dropdown & Debounced Sidebar Search Sync
  const searchBtn = document.getElementById('searchToggleBtn');
  const searchCloseBtn = document.getElementById('searchCloseBtn');
  const searchPanel = document.getElementById('searchBarPanel');
  const searchInput = document.getElementById('catalogSearchInput');
  const sidebarSearchInput = document.getElementById('catalogSidebarSearch');
  const headerSearchResults = document.getElementById('headerSearchResults');
  let fullSearchCatalogPromise = null;
  let latestHeaderSearchToken = 0;

  const getFullSearchCatalog = () => {
    if (fullSearchCatalogPromise) return fullSearchCatalogPromise;

    const catalogueUrl = searchPanel?.dataset.catalogueUrl;
    if (!catalogueUrl) {
      fullSearchCatalogPromise = Promise.resolve(CATALOG);
      return fullSearchCatalogPromise;
    }

    fullSearchCatalogPromise = fetch(catalogueUrl, {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin',
    })
      .then(response => (response.ok ? response.json() : null))
      .then(payload => (Array.isArray(payload?.products) ? payload.products : CATALOG))
      .catch(() => CATALOG);

    return fullSearchCatalogPromise;
  };

  const renderHeaderSearchResults = async (rawValue) => {
    if (!headerSearchResults) return;
    const q = (rawValue || '').trim().toLowerCase();
    if (!q) {
      headerSearchResults.hidden = true;
      headerSearchResults.innerHTML = '';
      return;
    }

    const token = ++latestHeaderSearchToken;
    const sourceCatalog = await getFullSearchCatalog();
    if (token !== latestHeaderSearchToken) return;

    const matches = sourceCatalog.filter(product => matchesSearchQuery(product, q));
    const collectionsBaseUrl = searchPanel?.dataset.collectionsUrl || '/collections';
    const viewAllHref = `${collectionsBaseUrl}?q=${encodeURIComponent(rawValue.trim())}`;

    if (matches.length === 0) {
      headerSearchResults.innerHTML = `
        <div class="header-search-empty">
          No ensembles matched "<strong>${escapeHTML(rawValue.trim())}</strong>". Try velvet, anarkali, cotton, or phiran.
        </div>
      `;
      headerSearchResults.hidden = false;
      return;
    }

    headerSearchResults.innerHTML = `
      <div class="header-search-results-head">
        <span>Showing ${Math.min(matches.length, 6)} of ${matches.length} matching ${matches.length === 1 ? 'style' : 'styles'}</span>
        <a href="${escapeHTML(viewAllHref)}" class="header-search-view-all">View all results →</a>
      </div>
      <div class="header-search-results-list">
        ${matches.slice(0, 6).map(prod => `
          <a href="${escapeHTML(prod.url || `product.html?id=${encodeURIComponent(prod.id)}`)}" class="header-search-result-item">
            <img src="${escapeHTML(sameOriginMediaUrl(prod.image))}" alt="${escapeHTML(prod.name)}" class="header-search-result-thumb" loading="lazy" decoding="async">
            <div class="header-search-result-info">
              <span class="header-search-result-title">${escapeHTML(prod.name)}</span>
              <span class="header-search-result-meta">${escapeHTML(prod.categoryName || prod.category)}</span>
              <span class="header-search-result-price">${formatPrice(prod.price)}</span>
            </div>
          </a>
        `).join('')}
      </div>
    `;
    headerSearchResults.hidden = false;
  };

  const applyCatalogSearch = (value, { updateHeaderDropdown = true, submitNavigation = false } = {}) => {
    StoreState.searchQuery = value;
    renderCatalog();

    if (updateHeaderDropdown) {
      renderHeaderSearchResults(value);
    }

    if (submitNavigation) {
      const trimmed = value.trim();
      const targetSection = document.getElementById('collection') || document.getElementById('collection-products');
      const gridMatches = getFilteredProducts();
      if (targetSection && document.getElementById('productsGrid') && (trimmed === '' || gridMatches.length > 0)) {
        if (headerSearchResults) headerSearchResults.hidden = true;
        targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
      } else if (trimmed !== '') {
        const collectionsBaseUrl = searchPanel?.dataset.collectionsUrl || '/collections';
        window.location.href = `${collectionsBaseUrl}?q=${encodeURIComponent(trimmed)}`;
      }
    }
  };
  const debouncedCatalogSearch = debounce(applyCatalogSearch, 250);

  searchBtn?.addEventListener('click', () => {
    const isOpen = searchPanel?.classList.toggle('open');
    if (isOpen) {
      searchInput?.focus();
      getFullSearchCatalog();
      if (searchInput?.value.trim()) {
        renderHeaderSearchResults(searchInput.value);
      }
    }
  });
  searchCloseBtn?.addEventListener('click', () => {
    searchPanel?.classList.remove('open');
    if (headerSearchResults) headerSearchResults.hidden = true;
  });
  searchInput?.addEventListener('input', e => {
    const val = e.target.value;
    if (sidebarSearchInput) sidebarSearchInput.value = val;
    debouncedCatalogSearch(val, { updateHeaderDropdown: true, submitNavigation: false });
  });
  searchInput?.addEventListener('search', e => {
    debouncedCatalogSearch.cancel();
    const val = e.target.value;
    if (sidebarSearchInput) sidebarSearchInput.value = val;
    applyCatalogSearch(val, { updateHeaderDropdown: true, submitNavigation: false });
  });
  searchInput?.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
      e.preventDefault();
      debouncedCatalogSearch.cancel();
      applyCatalogSearch(e.target.value, { updateHeaderDropdown: false, submitNavigation: true });
    }
  });
  sidebarSearchInput?.addEventListener('input', e => {
    const val = e.target.value;
    if (searchInput) searchInput.value = val;
    debouncedCatalogSearch(val, { updateHeaderDropdown: false, submitNavigation: false });
  });
  sidebarSearchInput?.addEventListener('search', e => {
    debouncedCatalogSearch.cancel();
    const val = e.target.value;
    if (searchInput) searchInput.value = val;
    applyCatalogSearch(val, { updateHeaderDropdown: false, submitNavigation: false });
  });

  // Mobile Filter Toggle
  const mobileFilterToggle = document.getElementById('mobileFilterToggle');
  const catalogSidebar = document.getElementById('catalogSidebar');
  mobileFilterToggle?.addEventListener('click', () => {
    const isOpen = catalogSidebar?.classList.toggle('is-open');
    mobileFilterToggle.setAttribute('aria-expanded', String(Boolean(isOpen)));
  });

  // Sort Select
  const sortSelect = document.getElementById('catalogSort');
  sortSelect?.addEventListener('change', e => {
    StoreState.sortBy = e.target.value;
    renderCatalog();
  });

  // Highlight Checkboxes
  document.getElementById('filterOnSale')?.addEventListener('change', e => {
    toggleHighlightFilter('onlySale', e.target.checked);
  });
  document.getElementById('filterWithVideo')?.addEventListener('change', e => {
    toggleHighlightFilter('onlyVideo', e.target.checked);
  });

  const priceMinInput = document.getElementById('priceMin');
  const priceMaxInput = document.getElementById('priceMax');
  if (priceMinInput && priceMaxInput) {
    const prices = CATALOG.map(product => product.price).filter(Number.isFinite);
    const catalogMinPrice = prices.length ? Math.floor(Math.min(...prices)) : 0;
    const catalogMaxPrice = prices.length ? Math.ceil(Math.max(...prices)) : 5000;

    priceMinInput.min = '0';
    priceMinInput.max = String(catalogMaxPrice);
    priceMinInput.placeholder = String(catalogMinPrice);
    priceMaxInput.min = '0';
    priceMaxInput.max = String(catalogMaxPrice);
    priceMaxInput.placeholder = String(catalogMaxPrice);

    const applyPriceRange = () => {
      const rawMin = priceMinInput.value.trim();
      const rawMax = priceMaxInput.value.trim();
      const parsedMin = rawMin === '' ? null : Number(rawMin);
      const parsedMax = rawMax === '' ? null : Number(rawMax);
      StoreState.minPrice = parsedMin !== null && Number.isFinite(parsedMin) ? Math.max(0, parsedMin) : null;
      StoreState.maxPrice = parsedMax !== null && Number.isFinite(parsedMax) ? Math.max(0, parsedMax) : null;
      syncPricePresetButtons();
      renderCatalog();
    };

    const debouncedPriceRange = debounce(applyPriceRange, 200);
    priceMinInput.addEventListener('input', debouncedPriceRange);
    priceMaxInput.addEventListener('input', debouncedPriceRange);
    priceMinInput.addEventListener('change', () => {
      debouncedPriceRange.cancel();
      applyPriceRange();
    });
    priceMaxInput.addEventListener('change', () => {
      debouncedPriceRange.cancel();
      applyPriceRange();
    });
  }

  // Newsletter Form
  document.getElementById('newsletterForm')?.addEventListener('submit', e => {
    e.preventDefault();
    const emailInput = document.getElementById('newsletterEmail');
    const feedback = document.getElementById('newsletterFeedback');
    if (emailInput && feedback) {
      const email = emailInput.value.trim();
      emailInput.value = email;
      if (!email || !emailInput.checkValidity()) {
        feedback.textContent = 'Please enter a valid email address.';
        emailInput.focus();
        return;
      }
      feedback.textContent = `Thank you for joining the Gurniwaz Circle, ${email}.`;
      emailInput.value = '';
    }
  });

  // Render catalog with the selected category or URL query parameters.
  if (document.getElementById('productsGrid')) {
    const params = new URLSearchParams(window.location.search);
    const initialQuery = params.get('q');
    if (initialQuery) {
      StoreState.searchQuery = initialQuery;
      if (searchInput) searchInput.value = initialQuery;
      if (sidebarSearchInput) sidebarSearchInput.value = initialQuery;
    }
    const initialSort = params.get('sort');
    if (initialSort && sortSelect && [...sortSelect.options].some(o => o.value === initialSort)) {
      StoreState.sortBy = initialSort;
      sortSelect.value = initialSort;
    }
    const initialStyle = params.get('style');
    if (initialStyle === 'Stitched' || initialStyle === 'Unstitched') {
      setStyleFilter(initialStyle);
    }
    const selectedCategory = window.storefrontSelectedCategory || params.get('category');
    if (selectedCategory) {
      setCategoryFilter(selectedCategory);
    } else {
      renderCatalog();
    }
  }
});

