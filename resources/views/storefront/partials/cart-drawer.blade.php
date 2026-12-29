<div class="drawer-backdrop" id="cartDrawerBackdrop" onclick="closeCartDrawer()"></div>
<aside class="cart-drawer" id="cartDrawer" aria-label="Shopping bag">
    <div class="drawer-header">
        <h3>Your Shopping Bag</h3>
        <button class="icon-btn" onclick="closeCartDrawer()" aria-label="Close bag">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>

    <div class="shipping-meter">
        <div id="shippingMeterText">Add <strong>₹2,999</strong> more for free prepaid express shipping</div>
        <div class="shipping-bar-track">
            <div class="shipping-bar-fill" id="shippingBarFill"></div>
        </div>
    </div>

    <div class="drawer-body" id="cartDrawerBody"></div>

    <div class="drawer-footer" id="cartDrawerFooter">
        <div class="promo-row">
            <input type="text" id="drawerPromoInput" data-validate-url="{{ route('storefront.checkout.coupon.validate') }}" placeholder="Enter promo code" aria-label="Promo code">
            <button type="button" class="btn btn-secondary btn-sm" onclick="applyPromoCode('drawerPromoInput')">Apply</button>
        </div>
        <p id="drawerPromoStatus" role="status" aria-live="polite" style="margin: -8px 0 12px; font-size: 0.8rem;"></p>
        <div class="summary-line">
            <span>Subtotal</span>
            <span id="drawerSubtotal">₹0</span>
        </div>
        <div class="summary-line" id="drawerDiscountRow" style="display:none; color: var(--accent-sage);">
            <span id="drawerDiscountLabel">Promo</span>
            <span id="drawerDiscount">-₹0</span>
        </div>
        <div class="summary-line">
            <span>Prepaid Shipping</span>
            <span id="drawerShipping">Free</span>
        </div>
        <div class="summary-line total">
            <span>Estimated Total</span>
            <span id="drawerTotal">₹0</span>
        </div>
        <a href="{{ route('storefront.checkout') }}" class="btn btn-primary btn-block">Proceed to Checkout</a>
    </div>
</aside>
