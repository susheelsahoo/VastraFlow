@extends('layouts.storefront')

@section('title', 'Checkout — Gurniwaz')
@section('main-class', 'container')

@section('content')
    @if (session('order_number'))
    <!-- Order Confirmation Screen -->
    <section class="checkout-panel order-confirmed-box" id="orderConfirmedBox" style="max-width: 680px; margin: 18px auto 28px;">
      <div class="order-check-circle">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
      </div>
      <span class="eyebrow">{{ session('payment_status') === 'paid' ? 'Payment Confirmed' : 'Order Received' }}</span>
      <h1 class="section-heading" style="margin: 8px 0 8px;">
        Thank you{{ session('order_name') ? ', '.session('order_name') : '' }} for your order!
      </h1>
      <div class="order-ref-pill">
        Order Reference: <strong>{{ session('order_number') }}</strong>
      </div>
      @if (session('payment_reference'))
        <p style="color: var(--accent-sage); font-size: 0.85rem; font-weight: 600; margin: 0 auto 10px;">
          Razorpay Payment ID: {{ session('payment_reference') }}
        </p>
      @endif
      <p style="color: var(--ink-secondary); max-width: 500px; margin: 0 auto 18px; font-size: 0.94rem;">
        @if (session('payment_status') === 'paid')
          Your online payment has been verified and your order is confirmed. Dispatch updates will be sent shortly.
        @else
          Your order has been placed successfully. Our boutique team will confirm payment and dispatch details shortly.
        @endif
      </p>

      <div class="order-confirm-summary">
        @if (session('order_email'))
          <div>
            <span>Confirmation Email</span>
            <strong>{{ session('order_email') }}</strong>
          </div>
        @endif
        @if (session('order_delivery'))
          <div>
            <span>Payment Method</span>
            <strong>
              @if (session('order_delivery') === 'razorpay')
                Paid Online (Razorpay)
              @elseif (session('order_delivery') === 'cod')
                Cash on Delivery
              @else
                Prepaid
              @endif
            </strong>
          </div>
        @endif
        @if (session('order_total') !== null)
          <div>
            <span>Order Total</span>
            <strong>₹{{ number_format((float) session('order_total'), 2) }}</strong>
          </div>
        @endif
      </div>

      <div class="order-confirm-actions">
        <a href="{{ route('storefront.collections') }}" class="btn btn-primary">Continue Shopping</a>
        @auth('customer')
          <a href="{{ route('customer.account') }}#orders" class="btn btn-secondary">View My Orders</a>
        @else
          <a href="{{ route('storefront.home') }}" class="btn btn-secondary">Return to Home</a>
        @endauth
      </div>
    </section>
    @endif

    <div class="fc-checkout-shell" id="checkoutMain" @if (session('order_number')) style="display: none;" @endif>
      <!-- Clean Official Checkout Bar -->
      <div class="fc-topbar">
        <div class="fc-topbar-left">
          <a href="{{ route('storefront.collections') }}" class="fc-topbar-back">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Checkout Bag</span>
          </a>
          <span class="fc-topbar-count" id="fcBagCountLabel"></span>
        </div>
        <div class="fc-topbar-actions">
          <span class="fc-topbar-link" style="color: var(--accent-sage); font-weight: 600;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <span>100% Secure Boutique Checkout</span>
          </span>
        </div>
      </div>

      <div class="fc-checkout-grid">
        <!-- Left Main Column -->
        <div class="fc-main-col">
          <!-- Delivery Pincode Strip -->
          <div class="fc-pincode-bar">
            <div class="fc-pincode-left">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
              <label for="quickPincodeInput" style="font-weight: 600; white-space: nowrap;">Delivery Pincode:</label>
              <input
                type="text"
                id="quickPincodeInput"
                class="fc-pincode-input"
                maxlength="12"
                inputmode="numeric"
                value="{{ old('postal_code', $defaultShippingAddress?->postal_code) }}"
                placeholder="160009"
              >
              <span class="fc-pincode-status" id="quickPincodeStatus"></span>
            </div>
            <button type="button" id="applyPincodeBtn" class="fc-btn-outline-accent">Apply</button>
          </div>

          <!-- Live Bag Items (FirstCry Card Rows) -->
          <div id="checkoutItems" class="fc-items-list"></div>

          <!-- Delivery Address & Payment Method Card -->
          <section class="fc-card">
            <div class="fc-section-heading">
              <h2>Delivery &amp; Payment</h2>
              <span class="fc-section-sub">Secure Boutique Checkout</span>
            </div>

            @if ($customer)
              <div class="account-callout" style="margin-bottom: 16px;">
                <div>
                  <strong>Signed in as {{ $customer->fullName() }}</strong>
                  <p>{{ $customer->email }}</p>
                </div>
                <a href="{{ route('customer.account') }}" class="btn btn-secondary">My Account</a>
              </div>
              @if ($addresses->isNotEmpty())
                <div class="form-field full" style="margin-bottom: 18px;">
                  <label for="savedAddressSelect">Use Saved Address</label>
                  <select id="savedAddressSelect">
                    <option value="">Choose a saved address or type below</option>
                    @foreach ($addresses as $savedAddress)
                      <option
                        value="{{ $savedAddress->id }}"
                        data-recipient="{{ $savedAddress->recipient_name }}"
                        data-address="{{ trim($savedAddress->address_line_1.($savedAddress->address_line_2 ? ', '.$savedAddress->address_line_2 : '')) }}"
                        data-city="{{ trim($savedAddress->city.($savedAddress->state && $savedAddress->state !== $savedAddress->city ? ', '.$savedAddress->state : '')) }}"
                        data-postal="{{ $savedAddress->postal_code }}"
                        @selected($defaultShippingAddress?->id === $savedAddress->id)
                      >
                        {{ $savedAddress->label ?: 'Address' }} — {{ $savedAddress->address_line_1 }}, {{ $savedAddress->city }} {{ $savedAddress->postal_code }}
                      </option>
                    @endforeach
                  </select>
                </div>
              @endif
            @else
              <div class="account-callout" style="margin-bottom: 16px;">
                <div>
                  <strong>Checking out as guest</strong>
                  <p>Sign in to pre-fill saved addresses and track orders in one place.</p>
                </div>
                <div class="account-callout-actions">
                  <a href="{{ route('customer.login') }}" class="btn btn-secondary">Sign in</a>
                  <a href="{{ route('customer.register') }}" class="btn btn-secondary">Create account</a>
                </div>
              </div>
            @endif

            @php
              $defaultAddressLine = $defaultShippingAddress
                  ? trim($defaultShippingAddress->address_line_1.($defaultShippingAddress->address_line_2 ? ', '.$defaultShippingAddress->address_line_2 : ''))
                  : '';
              $defaultCityState = $defaultShippingAddress
                  ? trim($defaultShippingAddress->city.($defaultShippingAddress->state && $defaultShippingAddress->state !== $defaultShippingAddress->city ? ', '.$defaultShippingAddress->state : ''))
                  : '';
            @endphp

            <form id="checkoutForm" method="POST" action="{{ route('storefront.checkout.store') }}">
              @csrf
              <input type="hidden" name="cart" id="cartPayload">
              <input type="hidden" name="idempotency_key" id="checkoutIdempotencyKey" value="{{ old('idempotency_key', $checkoutIdempotencyKey ?? '') }}">
              <input type="hidden" name="promo_code" id="checkoutPromoCode" value="{{ old('promo_code') }}">
              <div class="form-grid">
                <div class="form-field full">
                  <label for="email">Contact Email / WhatsApp Updates</label>
                  <input type="email" id="email" name="email" value="{{ old('email', $customer?->email) }}" required maxlength="254" placeholder="simran.kaur@example.com">
                  @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-field full">
                  <label for="phone">WhatsApp Number (include country code)</label>
                  <input type="tel" id="phone" name="phone" value="{{ old('phone', $customer?->phone ?? $defaultShippingAddress?->phone) }}" required maxlength="30" autocomplete="tel" placeholder="+91 98765 43210">
                  @error('phone')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                  <label for="firstName">First Name</label>
                  <input type="text" id="firstName" name="first_name" value="{{ old('first_name', $customer?->first_name) }}" required maxlength="100" placeholder="Simran">
                  @error('first_name')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                  <label for="lastName">Last Name</label>
                  <input type="text" id="lastName" name="last_name" value="{{ old('last_name', $customer?->last_name) }}" required maxlength="100" placeholder="Gill">
                  @error('last_name')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-field full">
                  <label for="address">Street Address / House No.</label>
                  <input type="text" id="address" name="address" value="{{ old('address', $defaultAddressLine) }}" required maxlength="255" placeholder="House 142, Sector 9-B">
                  @error('address')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                  <label for="city">City &amp; State</label>
                  <input type="text" id="city" name="city" value="{{ old('city', $defaultCityState) }}" required maxlength="120" placeholder="Chandigarh, PB">
                  @error('city')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                  <label for="postal">PIN / Postal Code</label>
                  <input type="text" id="postal" name="postal_code" value="{{ old('postal_code', $defaultShippingAddress?->postal_code) }}" required maxlength="20" placeholder="160009">
                  @error('postal_code')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                @if ($customer && $addresses->count() < 10)
                  <div class="form-field full">
                    <label class="account-checkbox">
                      <input type="checkbox" name="save_address" value="1" @checked(old('save_address'))>
                      <span>Save this delivery address to my account</span>
                    </label>
                  </div>
                @endif
              </div>

              <div class="fc-section-heading" style="margin-top: 24px;">
                <h2>Payment &amp; Shipping Method</h2>
                <span class="fc-section-sub">100% Secure Payments</span>
              </div>

              <div class="fc-payment-methods">
                <label class="fc-payment-option">
                  <span class="fc-payment-option-left">
                    <input type="radio" name="delivery_method" value="prepaid" checked>
                    <span>
                      <strong>{{ $razorpayEnabled ? 'Pay Online (Razorpay)' : 'Prepaid (Razorpay)' }}</strong>
                      <small>UPI, Cards, NetBanking · Priority dispatch</small>
                    </span>
                  </span>
                  <span class="fc-payment-free" id="expressCostLabel">Free</span>
                </label>
                <label class="fc-payment-option">
                  <span class="fc-payment-option-left">
                    <input type="radio" name="delivery_method" value="cod">
                    <span>
                      <strong>Cash on Delivery</strong>
                      <small>Pay cash or UPI on doorstep delivery</small>
                    </span>
                  </span>
                  <span class="fc-payment-free">Free</span>
                </label>
              </div>

              @error('payment')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
              @error('promo_code')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
              @error('cart')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
            </form>
          </section>
        </div>

        <!-- Right Sticky Payment & Coupon Sidebar -->
        <aside class="fc-summary-col" aria-label="Coupon and payment information">
          <!-- Apply Coupon Card -->
          <div class="fc-card fc-card--compact">
            <div class="fc-coupon-head">
              <span class="fc-coupon-title">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/></svg>
                <span>Apply Coupon</span>
              </span>
              <button type="button" id="checkoutClearPromoBtn" class="fc-coupon-remove" onclick="clearPromoCode()" hidden>Remove</button>
            </div>
            <div class="fc-coupon-input-wrap">
              <input
                type="text"
                id="checkoutPromoInput"
                data-validate-url="{{ route('storefront.checkout.coupon.validate') }}"
                placeholder="Enter Coupon Code"
                aria-label="Coupon code"
                value="{{ old('promo_code') }}"
              >
              <button type="button" id="checkoutApplyPromoBtn" class="fc-coupon-apply-btn" onclick="applyPromoCode('checkoutPromoInput')">APPLY</button>
            </div>
            <p id="checkoutPromoStatus" class="fc-coupon-status" role="status" aria-live="polite"></p>
          </div>

          <!-- Illustrated Free Shipping Banner Card -->
          <div class="fc-shipping-banner">
            <span class="fc-shipping-illustration" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            </span>
            <div>
              <strong>Free Shipping</strong>
              <span>On Prepaid Orders Across India · 7-Day Exchange</span>
            </div>
          </div>

          <!-- Payment Information Breakdown Card -->
          <div class="fc-card fc-payment-card">
            <h3>Payment Information</h3>
            <div class="fc-pay-row">
              <span>Value of Products</span>
              <span class="fc-pay-row-colon">:</span>
              <span class="fc-pay-row-val" id="coSubtotal">₹0</span>
            </div>
            <div class="fc-pay-row is-discount" id="checkoutDiscountRow" style="display:none;">
              <span id="checkoutDiscountLabel">Discount (-)</span>
              <span class="fc-pay-row-colon">:</span>
              <span class="fc-pay-row-val" id="coDiscount">−₹0</span>
            </div>
            <div class="fc-pay-row">
              <span>Shipping (+)</span>
              <span class="fc-pay-row-colon">:</span>
              <span class="fc-pay-row-val"><span id="coShipping" class="fc-pay-free">FREE</span><span class="fc-pay-strike">₹100</span></span>
            </div>
            <div class="fc-pay-row">
              <span>GST</span>
              <span class="fc-pay-row-colon">:</span>
              <span class="fc-pay-row-val" id="coTax">Included</span>
            </div>

            <div class="fc-ribbon-note">
              Complimentary prepaid shipping &amp; 7-day easy size exchange included.
            </div>

            <hr class="fc-pay-divider">
            <div class="fc-pay-row">
              <span>Order Total</span>
              <span class="fc-pay-row-colon">:</span>
              <span class="fc-pay-row-val" id="coOrderTotal">₹0</span>
            </div>
            <hr class="fc-pay-divider">
            <div class="fc-pay-row is-net">
              <span>Net Payment</span>
              <span class="fc-pay-row-colon">:</span>
              <span class="fc-pay-row-val" id="coTotal">₹0</span>
            </div>
            <p class="fc-tax-caption">Sale price inclusive of all taxes (GST included)</p>

            <div id="checkoutPaymentError" class="account-error" role="alert" hidden style="margin-top: 12px;"></div>
            <p id="checkoutPaymentStatus" role="status" style="margin-top: 8px; font-size: 0.84rem;"></p>

            <button type="submit" form="checkoutForm" id="checkoutSubmitButton" class="fc-cta-primary fc-cta-primary--full" style="margin-top: 12px;">
              {{ $razorpayEnabled ? 'Pay Now with Razorpay' : 'Place Cash on Delivery Order' }}
            </button>

            <p id="checkoutPaymentNote" style="font-size: 0.75rem; color: var(--ink-muted); text-align: center; margin: 10px 0 0;">
              Prepaid orders are paid securely through Razorpay. Cash on Delivery orders are recorded without online payment.
            </p>
          </div>
        </aside>
      </div>
    </div>
@endsection

@push('scripts')
<script>
    const orderConfirmed = @json((bool) session('order_number'));
    function renderCheckoutSummary() {
      const container = document.getElementById('checkoutItems');
      if (!container) return;

      const bagCountLabel = document.getElementById('fcBagCountLabel');
      const totalItems = StoreState.cart.reduce((sum, item) => sum + Number(item.qty || 0), 0);
      if (bagCountLabel) {
        bagCountLabel.textContent = totalItems > 0 ? `(${totalItems} ${totalItems === 1 ? 'item' : 'items'})` : '';
      }

      if (StoreState.cart.length === 0) {
        container.innerHTML = `
          <div class="fc-card" style="text-align:center; padding: 32px 20px;">
            <h3 style="margin: 0 0 8px; font-size: 1.35rem; font-family: var(--font-display); color: var(--ink-primary);">Your shopping bag is empty</h3>
            <p style="color: var(--ink-muted); margin-bottom: 16px; font-size: 0.9rem;">Explore our handcrafted stitched suits, Anarkalis, and festive ensembles.</p>
            <a href="{{ route('storefront.collections') }}" class="fc-btn-outline-accent" style="display:inline-block;">Explore Collections</a>
          </div>
        `;
      } else {
        container.innerHTML = StoreState.cart.map((item, idx) => {
          const prod = CATALOG.find(candidate => String(candidate.id) === String(item.id));
          const variant = prod?.variants?.find(v => String(v.id) === String(item.variantId));
          const maxQty = Math.max(1, Math.min(20, Number(variant?.availableQuantity || item.qty || 1)));
          const itemUrl = item.url || prod?.url || `product.html?id=${encodeURIComponent(item.id)}`;
          const compareAt = prod?.compareAt && Number(prod.compareAt) > Number(item.price) ? Number(prod.compareAt) : null;
          const discountPct = compareAt ? Math.round(((compareAt - Number(item.price)) / compareAt) * 100) : 0;
          const qtyOptions = Array.from({ length: maxQty }, (_, i) => i + 1)
            .map(n => `<option value="${n}" ${Number(item.qty) === n ? 'selected' : ''}>${n}</option>`)
            .join('');

          return `
            <article class="fc-item-card">
              <div class="fc-item-body">
                <div class="fc-item-media">
                  <a href="${escapeHTML(itemUrl)}">
                    <img src="${escapeHTML(item.image)}" alt="${escapeHTML(item.name)}" loading="lazy" decoding="async">
                  </a>
                  <label class="fc-qty-wrap">
                    <span>Qty :</span>
                    <select class="fc-qty-select" aria-label="Quantity for ${escapeHTML(item.name)}" onchange="setCartQty(${idx}, this.value)">
                      ${qtyOptions}
                    </select>
                  </label>
                </div>
                <div class="fc-item-info">
                  <a href="${escapeHTML(itemUrl)}" class="fc-item-title">${escapeHTML(item.name)}</a>
                  <div class="fc-item-variant">${escapeHTML(item.variant)}</div>
                  <div class="fc-item-price-row">
                    <span class="fc-item-price-now">${formatPrice(Number(item.price) * Number(item.qty))}</span>
                    ${compareAt ? `<span class="fc-item-price-mrp">${formatPrice(compareAt * Number(item.qty))}</span>` : ''}
                    ${discountPct > 0 ? `<span class="fc-item-discount">${discountPct}% OFF</span>` : ''}
                  </div>
                  <div class="fc-item-tax-note">Price inclusive of all taxes</div>
                  <span class="fc-item-tag">${escapeHTML(prod?.categoryName || prod?.category || 'Boutique Edit')}</span>
                  <div class="fc-item-dispatch-meta">
                    <span>
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                      Dispatches within 24 hours from Gurniwaz Boutique
                    </span>
                    <span>
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                      Easy 7-day size exchange
                    </span>
                  </div>
                </div>
              </div>
              <div class="fc-item-actions">
                <button type="button" class="fc-item-action-btn" onclick="removeFromCart(${idx})">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                  <span>Remove</span>
                </button>
                <button type="button" class="fc-item-action-btn" onclick="moveCartItemToWishlist(${idx})">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                  <span>Move to Wishlist</span>
                </button>
              </div>
            </article>
          `;
        }).join('');
      }

      const subtotal = StoreState.cart.reduce((sum, item) => sum + Number(item.price) * Number(item.qty), 0);
      const discount = Math.min(subtotal, Number(StoreState.promoDiscount || 0));
      const shipping = 0;
      const total = Math.max(0, subtotal - discount);

      document.getElementById('coSubtotal').textContent = formatPrice(subtotal);
      const discountRow = document.getElementById('checkoutDiscountRow');
      if (discountRow) {
        discountRow.style.display = discount > 0 ? 'grid' : 'none';
        document.getElementById('checkoutDiscountLabel').textContent = StoreState.promo ? `Discount (${StoreState.promo})` : 'Discount (-)';
        document.getElementById('coDiscount').textContent = `−${formatPrice(discount)}`;
      }
      const clearPromoBtn = document.getElementById('checkoutClearPromoBtn');
      if (clearPromoBtn) clearPromoBtn.hidden = !StoreState.promo;
      const checkoutPromoInput = document.getElementById('checkoutPromoInput');
      if (checkoutPromoInput && StoreState.promo && !checkoutPromoInput.value) {
        checkoutPromoInput.value = StoreState.promo;
      }

      document.getElementById('coShipping').textContent = shipping === 0 ? 'FREE' : formatPrice(shipping);
      document.getElementById('expressCostLabel').textContent = shipping === 0 ? 'Free' : formatPrice(shipping);
      document.getElementById('coTax').textContent = 'Included';
      document.getElementById('coOrderTotal').textContent = formatPrice(total);
      document.getElementById('coTotal').textContent = formatPrice(total);
      const stickyTotal = document.getElementById('coStickyTotal');
      if (stickyTotal) stickyTotal.textContent = formatPrice(total);
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (orderConfirmed && typeof StoreState !== 'undefined') {
        try { sessionStorage.removeItem('gurniwaz_checkout_idem'); } catch (_) {}
        StoreState.cart = [];
        if (typeof saveState === 'function') saveState();
        if (typeof updateBadges === 'function') updateBadges();
        if (typeof renderCartDrawer === 'function') renderCartDrawer();
        return;
      }
      renderCheckoutSummary();
      const quickPincodeInput = document.getElementById('quickPincodeInput');
      const quickPincodeStatus = document.getElementById('quickPincodeStatus');
      const applyPincodeBtn = document.getElementById('applyPincodeBtn');
      const postalInput = document.getElementById('postal');

      const syncPincodeStatus = (pin) => {
        if (!quickPincodeStatus) return;
        const cleaned = String(pin || '').trim();
        quickPincodeStatus.textContent = cleaned.length >= 4
          ? `Free express dispatch available to ${cleaned}`
          : '';
      };

      syncPincodeStatus(postalInput?.value || quickPincodeInput?.value);
      applyPincodeBtn?.addEventListener('click', () => {
        const pin = quickPincodeInput?.value.trim() || '';
        if (postalInput) postalInput.value = pin;
        syncPincodeStatus(pin);
      });
      postalInput?.addEventListener('input', () => {
        if (quickPincodeInput) quickPincodeInput.value = postalInput.value;
        syncPincodeStatus(postalInput.value);
      });
      quickPincodeInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
          event.preventDefault();
          applyPincodeBtn?.click();
        }
      });

      const checkoutPromoInput = document.getElementById('checkoutPromoInput');
      checkoutPromoInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
          event.preventDefault();
          applyPromoCode('checkoutPromoInput');
        }
      });

      const savedAddressSelect = document.getElementById('savedAddressSelect');
      savedAddressSelect?.addEventListener('change', (event) => {
        const selected = event.target.selectedOptions[0];
        if (!selected || !selected.value) return;
        document.getElementById('address').value = selected.dataset.address || '';
        document.getElementById('city').value = selected.dataset.city || '';
        const newPin = selected.dataset.postal || '';
        if (postalInput) postalInput.value = newPin;
        if (quickPincodeInput) quickPincodeInput.value = newPin;
        syncPincodeStatus(newPin);
      });
      document.getElementById('email')?.addEventListener('change', () => {
        if (StoreState.promo && typeof refreshAppliedPromo === 'function') {
          refreshAppliedPromo(true);
        }
      });
      const checkoutForm = document.getElementById('checkoutForm');
      const checkoutSubmitButton = document.getElementById('checkoutSubmitButton');
      const paymentStatus = document.getElementById('checkoutPaymentStatus');
      const errorBox = document.getElementById('checkoutPaymentError');
      const paymentNote = document.getElementById('checkoutPaymentNote');
      const idempotencyInput = document.getElementById('checkoutIdempotencyKey');
      const razorpayEnabled = {{ Illuminate\Support\Js::from((bool) $razorpayEnabled) }};
      const IDEM_STORAGE_KEY = 'gurniwaz_checkout_idem';
      let isSubmitting = false;

      const generateKey = () => (window.crypto?.randomUUID
        ? window.crypto.randomUUID()
        : `gw_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 14)}`);

      const currentCartSignature = () => JSON.stringify(
        [StoreState.promo || '', ...(StoreState.cart || []).map(item => `${item.id}:${item.variantId || item.variant || ''}:${item.qty}`)]
      );

      const syncCheckoutIdempotencyKey = (forceRotate = false) => {
        if (!idempotencyInput) return '';
        const sig = currentCartSignature();
        let stored = null;
        try {
          stored = JSON.parse(sessionStorage.getItem(IDEM_STORAGE_KEY) || 'null');
        } catch (_) {}

        if (!forceRotate && stored?.key && stored?.sig === sig) {
          idempotencyInput.value = stored.key;
          return stored.key;
        }

        const freshKey = (!forceRotate && !stored?.sig && idempotencyInput.value)
          ? idempotencyInput.value
          : generateKey();
        idempotencyInput.value = freshKey;
        try {
          sessionStorage.setItem(IDEM_STORAGE_KEY, JSON.stringify({ sig, key: freshKey }));
        } catch (_) {}
        return freshKey;
      };

      const clearStoredCheckoutIdempotencyKey = () => {
        try { sessionStorage.removeItem(IDEM_STORAGE_KEY); } catch (_) {}
      };

      syncCheckoutIdempotencyKey(false);

      const showPaymentError = (message) => {
        if (errorBox) {
          errorBox.textContent = message;
          errorBox.hidden = false;
        } else if (paymentStatus) {
          paymentStatus.textContent = message;
        }
      };

      const clearPaymentError = () => {
        if (errorBox) {
          errorBox.textContent = '';
          errorBox.hidden = true;
        }
        if (paymentStatus) {
          paymentStatus.textContent = '';
        }
      };

      const deliveryMethodInputs = checkoutForm?.querySelectorAll('input[name="delivery_method"]') ?? [];
      deliveryMethodInputs.forEach((input) => {
        input.addEventListener('change', () => {
          const isCod = input.value === 'cod';
          if (checkoutSubmitButton) {
            checkoutSubmitButton.textContent = isCod ? 'Place Cash on Delivery Order' : 'Pay Now with Razorpay';
          }
          if (paymentNote) {
            paymentNote.textContent = isCod
              ? 'Pay via cash or UPI when your order arrives at your doorstep.'
              : 'Prepaid orders are paid securely through Razorpay. Cash on Delivery orders are recorded without online payment.';
          }
        });
      });

      checkoutForm?.addEventListener('submit', async (event) => {
        if (isSubmitting) {
          event.preventDefault();
          return;
        }

        clearPaymentError();
        document.getElementById('cartPayload').value = JSON.stringify(StoreState.cart.map(item => ({
          id: item.id,
          qty: item.qty,
          variant: item.variant,
          variant_id: item.variantId
        })));
        document.getElementById('checkoutPromoCode').value = StoreState.promo || '';
        syncCheckoutIdempotencyKey(false);

        if (StoreState.cart.length === 0) {
          event.preventDefault();
          showPaymentError('Your shopping bag is empty. Please add an ensemble before checking out.');
          return;
        }

        const deliveryMethod = checkoutForm.querySelector('input[name="delivery_method"]:checked')?.value;
        if (deliveryMethod !== 'prepaid') {
          isSubmitting = true;
          if (checkoutSubmitButton) {
            checkoutSubmitButton.disabled = true;
            checkoutSubmitButton.textContent = 'Placing order...';
          }
          return;
        }

        event.preventDefault();
        if (!razorpayEnabled || typeof window.Razorpay === 'undefined') {
          showPaymentError('Razorpay could not load. Check your connection or choose Cash on Delivery.');
          return;
        }

        isSubmitting = true;
        checkoutSubmitButton.disabled = true;
        const originalLabel = checkoutSubmitButton.textContent;
        checkoutSubmitButton.textContent = 'Connecting to Razorpay...';

        try {
          const response = await fetch(checkoutForm.action, {
            method: 'POST',
            headers: {
              'Accept': 'application/json',
              'X-CSRF-TOKEN': checkoutForm.querySelector('input[name="_token"]')?.value,
            },
            body: new FormData(checkoutForm),
            credentials: 'same-origin',
          });
          const data = await response.json().catch(() => ({}));
          if (data.already_paid && data.redirect_url) {
            clearStoredCheckoutIdempotencyKey();
            StoreState.cart = [];
            if (typeof saveState === 'function') saveState();
            if (typeof updateBadges === 'function') updateBadges();
            window.location.href = data.redirect_url;
            return;
          }
          if (!response.ok || !data.razorpay_checkout) {
            if ((response.status >= 400 && response.status < 500 && data.errors?.payment) || response.status >= 500) {
              syncCheckoutIdempotencyKey(true);
            }
            const firstError = Object.values(data.errors ?? {}).flat()[0];
            throw new Error(firstError ?? data.message ?? 'Could not start Razorpay Checkout. Please try again.');
          }

          const payment = data.razorpay_checkout;
          let handled = false;
          const checkout = new window.Razorpay({
            key: payment.key,
            amount: payment.amount,
            currency: payment.currency,
            name: 'Gurniwaz Boutique',
            description: `Order ${payment.order_number}`,
            order_id: payment.order_id,
            prefill: { name: payment.name, email: payment.email },
            theme: { color: '#7A1F2B' },
            handler: async (result) => {
              handled = true;
              if (paymentStatus) paymentStatus.textContent = 'Verifying your payment…';
              checkoutSubmitButton.disabled = true;
              checkoutSubmitButton.textContent = 'Verifying payment...';
              try {
                const verification = await fetch(payment.verify_url, {
                  method: 'POST',
                  headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': checkoutForm.querySelector('input[name="_token"]')?.value,
                  },
                  body: JSON.stringify({
                    payment_id: payment.payment_id,
                    razorpay_order_id: result.razorpay_order_id,
                    razorpay_payment_id: result.razorpay_payment_id,
                    razorpay_signature: result.razorpay_signature,
                  }),
                  credentials: 'same-origin',
                });
                const verificationData = await verification.json().catch(() => ({}));
                if (!verification.ok || !verificationData.verified) {
                  const firstError = Object.values(verificationData.errors ?? {}).flat()[0];
                  throw new Error(firstError ?? verificationData.message ?? 'Razorpay could not confirm the payment yet. Please retry shortly.');
                }
                clearStoredCheckoutIdempotencyKey();
                StoreState.cart = [];
                if (typeof saveState === 'function') saveState();
                if (typeof updateBadges === 'function') updateBadges();
                window.location.href = verificationData.redirect_url || window.location.href;
              } catch (error) {
                isSubmitting = false;
                checkoutSubmitButton.disabled = false;
                checkoutSubmitButton.textContent = originalLabel;
                showPaymentError(error.message || 'Unable to confirm payment.');
              }
            },
            modal: {
              ondismiss: () => {
                if (!handled) {
                  isSubmitting = false;
                  checkoutSubmitButton.disabled = false;
                  checkoutSubmitButton.textContent = originalLabel;
                  showPaymentError('Payment was not completed. Click Pay Now to continue safely.');
                }
              },
            },
          });

          checkout.on('payment.failed', async (failedEvent) => {
            handled = true;
            const errMeta = failedEvent?.error || {};
            if (payment.failed_url) {
              try {
                await fetch(payment.failed_url, {
                  method: 'POST',
                  headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': checkoutForm.querySelector('input[name="_token"]')?.value,
                  },
                  body: JSON.stringify({
                    payment_id: payment.payment_id,
                    razorpay_order_id: payment.order_id,
                    error_description: errMeta?.description || 'Payment failed.',
                  }),
                  credentials: 'same-origin',
                });
              } catch (_) {}
            }
            syncCheckoutIdempotencyKey(true);
            isSubmitting = false;
            checkoutSubmitButton.disabled = false;
            checkoutSubmitButton.textContent = originalLabel;
            showPaymentError(errMeta?.description || 'Payment failed. Please retry or choose Cash on Delivery.');
          });

          checkout.open();
        } catch (error) {
          isSubmitting = false;
          checkoutSubmitButton.disabled = false;
          checkoutSubmitButton.textContent = originalLabel;
          showPaymentError(error.message || 'Could not start Razorpay Checkout. Please try again.');
        }
      });
    });
</script>
@if ($razorpayEnabled)
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
@endif
@endpush
