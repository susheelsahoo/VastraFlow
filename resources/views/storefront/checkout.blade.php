@extends('layouts.storefront')

@section('title', 'Checkout Preview — Gurniwaz')
@section('main-class', 'container')

@section('content')
    <div class="checkout-layout" id="checkoutMain">
      <!-- Shipping & Payment Form -->
      <section class="checkout-panel">
        <span class="eyebrow">Boutique Checkout Preview</span>
        <h2 style="margin-top: 6px;">Delivery &amp; Payment</h2>

        <form id="checkoutForm">
          <div class="form-grid">
            <div class="form-field full">
              <label for="email">Contact Email / WhatsApp Updates</label>
              <input type="email" id="email" required placeholder="simran.kaur@example.com">
            </div>
            <div class="form-field">
              <label for="firstName">First Name</label>
              <input type="text" id="firstName" required placeholder="Simran">
            </div>
            <div class="form-field">
              <label for="lastName">Last Name</label>
              <input type="text" id="lastName" required placeholder="Gill">
            </div>
            <div class="form-field full">
              <label for="address">Street Address / House No.</label>
              <input type="text" id="address" required placeholder="House 142, Sector 9-B">
            </div>
            <div class="form-field">
              <label for="city">City &amp; State</label>
              <input type="text" id="city" required placeholder="Chandigarh, PB">
            </div>
            <div class="form-field">
              <label for="postal">PIN / Postal Code</label>
              <input type="text" id="postal" required placeholder="160009">
            </div>
          </div>

          <h3 style="font-family: var(--font-display); font-size: 1.4rem; margin-top: 28px;">Payment &amp; Shipping Method</h3>
          <div class="radio-cards">
            <label class="radio-card">
              <span><input type="radio" name="delivery" value="prepaid" checked> Prepaid UPI / Card (Free Express Courier)</span>
              <strong id="expressCostLabel">Free</strong>
            </label>
            <label class="radio-card">
              <span><input type="radio" name="delivery" value="cod"> Cash on Delivery (3–5 Days)</span>
              <strong>Free</strong>
            </label>
          </div>

          <h3 style="font-family: var(--font-display); font-size: 1.4rem; margin-top: 16px;">UPI / Card Details (Demo Mode)</h3>
          <div class="form-grid" style="margin-top: 12px;">
            <div class="form-field full">
              <label for="cardNum">UPI ID or Card Number</label>
              <input type="text" id="cardNum" value="gurniwaz-demo@upi • 4242 •••• 4242" required>
            </div>
            <div class="form-field">
              <label for="expiry">Expiry</label>
              <input type="text" id="expiry" value="08 / 29" required>
            </div>
            <div class="form-field">
              <label for="cvc">CVC</label>
              <input type="text" id="cvc" value="842" required>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block" style="margin-top: 24px;">
            Place Order
          </button>
          <p style="font-size: 0.78rem; color: var(--ink-muted); text-align: center; margin-top: 12px;">
            Client preview only — no order is saved and no real payment is processed.
          </p>
        </form>
      </section>

      <!-- Order Summary -->
      <aside class="checkout-panel" style="background-color: var(--bg-muted);">
        <h2>Order Summary</h2>
        <div id="checkoutItems" style="display:flex; flex-direction:column; gap: 14px; margin-bottom: 20px;"></div>

        <div class="promo-row">
          <input type="text" id="promoInput" placeholder="Promo code (GURNIWAZ10)">
          <button type="button" class="btn btn-secondary btn-sm" onclick="applyPromoCode()">Apply</button>
        </div>

        <div class="summary-line"><span>Subtotal</span><span id="coSubtotal">₹0</span></div>
        <div class="summary-line" id="coDiscountRow" style="display:none; color: var(--accent-sage);"><span>Promo (10% Off)</span><span id="coDiscount">-₹0</span></div>
        <div class="summary-line"><span>Prepaid Shipping</span><span id="coShipping">Free</span></div>
        <div class="summary-line"><span>GST (Included / 5%)</span><span id="coTax">₹0</span></div>
        <div class="summary-line total" style="border-top: 1px solid var(--border-medium); padding-top: 12px;">
          <span>Total</span>
          <span id="coTotal">₹0</span>
        </div>
      </aside>
    </div>

    <!-- Order Confirmation Screen (hidden until submit) -->
    <section class="checkout-panel order-confirmed-box" id="orderConfirmedBox" style="display:none; max-width: 680px; margin: 48px auto;">
      <div class="order-check-circle">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
      </div>
      <span class="eyebrow">Order Confirmed</span>
      <h1 class="section-heading" style="margin: 10px 0 12px;">Thank you, <span id="confirmName">Simran</span>.</h1>
      <p style="color: var(--ink-secondary); max-width: 460px; margin: 0 auto 24px;">
        Your Gurniwaz couture order <strong id="confirmOrderId">#GNW-84920</strong> is confirmed for dispatch. An order summary has been sent to <strong id="confirmEmail"></strong>.
      </p>
      <a href="{{ route('storefront.home') }}" class="btn btn-primary">Return to Storefront</a>
    </section>
@endsection

@push('scripts')
<script>
    function renderCheckoutSummary() {
      const container = document.getElementById('checkoutItems');
      if (!container) return;

      if (StoreState.cart.length === 0) {
        container.innerHTML = `
          <div style="padding: 18px; background: var(--bg-surface); border-radius: var(--radius-md); text-align:center;">
            <p style="color: var(--ink-muted); margin-bottom: 12px;">Your bag is currently empty.</p>
            <button type="button" class="btn btn-secondary btn-sm" onclick="addToCart('asmaira-velvet-suit', null, 1, false); renderCheckoutSummary();">Add Sample Velvet Suit (₹3,499)</button>
          </div>
        `;
      } else {
        container.innerHTML = StoreState.cart.map(item => `
          <div class="cart-item" style="border-color: var(--border-light);">
            <img src="${item.image}" alt="${item.name}" style="width:64px; height:68px;">
            <div class="cart-item-details">
              <div class="cart-item-top">
                <span class="cart-item-title">${item.name}</span>
                <strong>${formatPrice(item.price * item.qty)}</strong>
              </div>
              <div class="cart-item-variant">${item.variant} • Qty ${item.qty}</div>
            </div>
          </div>
        `).join('');
      }

      const { subtotal, discount, shipping, total } = getCartTotals();
      const tax = Math.round((subtotal - discount) * 0.05);
      document.getElementById('coSubtotal').textContent = formatPrice(subtotal);
      const dRow = document.getElementById('coDiscountRow');
      if (discount > 0) {
        dRow.style.display = 'flex';
        document.getElementById('coDiscount').textContent = `−${formatPrice(discount)}`;
      } else {
        dRow.style.display = 'none';
      }
      document.getElementById('coShipping').textContent = shipping === 0 ? 'Free' : formatPrice(shipping);
      document.getElementById('expressCostLabel').textContent = shipping === 0 ? 'Free' : formatPrice(shipping);
      document.getElementById('coTax').textContent = formatPrice(tax);
      document.getElementById('coTotal').textContent = formatPrice(total + tax);
    }

    document.addEventListener('DOMContentLoaded', () => {
      renderCheckoutSummary();
      document.getElementById('checkoutForm')?.addEventListener('submit', e => {
        e.preventDefault();
        const name = document.getElementById('firstName').value.trim() || 'Guest';
        const email = document.getElementById('email').value.trim();
        document.getElementById('confirmName').textContent = name;
        document.getElementById('confirmEmail').textContent = email;
        document.getElementById('confirmOrderId').textContent = `#GNW-${Math.floor(10000 + Math.random() * 89999)}`;
        StoreState.cart = [];
        StoreState.promo = '';
        saveState();
        updateBadges();
        document.getElementById('checkoutMain').style.display = 'none';
        document.getElementById('orderConfirmedBox').style.display = 'block';
      });
    });
</script>
@endpush
