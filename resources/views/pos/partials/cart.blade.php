<aside class="pos-cart" aria-label="Current sale">
    <div class="pos-cart-heading">
        <div>
            <span class="pos-eyebrow">Current sale</span>
            <h2>Order #Preview</h2>
        </div>
        <button type="button" class="btn btn-sm btn-light" data-clear-cart>Clear</button>
    </div>

    <div class="pos-customer-field">
        <label for="posCustomerSearch" class="form-label">Customer</label>
        <div class="input-group">
            <span class="input-group-text" aria-hidden="true">⌕</span>
            <input type="search" id="posCustomerSearch" class="form-control" placeholder="Search phone or name">
            <button type="button" class="btn btn-outline-secondary" data-preview-action="Customer creation will be connected in the functional POS module.">Add</button>
        </div>
    </div>

    <div class="pos-cart-items" data-cart-items></div>

    <div class="pos-empty-cart" data-empty-cart hidden>
        <span aria-hidden="true">▱</span>
        <strong>Cart is empty</strong>
        <p>Scan a barcode or select a product to begin.</p>
    </div>

    <div class="pos-discount-row">
        <button type="button" class="btn btn-light" data-preview-action="Discount rules are pending approval.">＋ Add discount</button>
        <button type="button" class="btn btn-light" data-preview-action="Sale notes will be saved with the functional POS module.">＋ Add note</button>
    </div>

    <div class="pos-summary">
        <div><span>Subtotal</span><strong data-cart-subtotal>₹0</strong></div>
        <div><span>Discount</span><strong>—</strong></div>
        <div><span>Tax</span><strong>Pending rules</strong></div>
        <div class="pos-total"><span>Total</span><strong data-cart-total>₹0</strong></div>
    </div>

    <div class="pos-payment-methods" role="group" aria-label="Preview payment method">
        <button type="button" class="is-active" data-payment-method="Cash">Cash</button>
        <button type="button" data-payment-method="Card">Card</button>
        <button type="button" data-payment-method="UPI">UPI</button>
        <button type="button" data-payment-method="Split">Split</button>
    </div>

    <button type="button" class="btn pos-pay-button" data-complete-sale>
        <span>Preview payment</span>
        <strong data-pay-total>₹0</strong>
    </button>

    <div class="pos-cart-actions">
        <button type="button" class="btn btn-light" data-preview-action="Hold-sale behavior will be implemented after POS rules are approved.">Hold sale</button>
        <button type="button" class="btn btn-light" data-preview-action="Receipt printing requires the approved printer and receipt format.">Receipt preview</button>
    </div>
</aside>
