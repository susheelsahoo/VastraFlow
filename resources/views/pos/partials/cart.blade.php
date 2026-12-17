<form class="pos-cart" aria-label="Current sale" method="POST" action="{{ route('pos.sales.store') }}" data-pos-sale-form>
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
    <input type="hidden" name="items" value="{{ old('items', '') }}" data-sale-items>
    <input type="hidden" name="payment_method" value="cash" data-selected-payment>
    @if ($staffUser->isAdmin())
        <input type="hidden" name="store_id" value="{{ $selectedStoreId }}">
    @endif
    <div class="pos-cart-heading">
        <div>
            <span class="pos-eyebrow">Current sale</span>
            <h2>Current cart</h2>
        </div>
        <button type="button" class="btn btn-sm btn-light" data-clear-cart>Clear</button>
    </div>

    <div class="pos-cart-items" data-cart-items></div>

    <div class="pos-empty-cart" data-empty-cart hidden>
        <span aria-hidden="true">▱</span>
        <strong>Cart is empty</strong>
        <p>Scan a barcode or select a product to begin.</p>
    </div>

    <div class="pos-summary">
        <div><span>Subtotal</span><strong data-cart-subtotal>₹0</strong></div>
        <div><span>Discount</span><strong>₹0.00</strong></div>
        <div><span>Tax</span><strong>Included</strong></div>
        <div class="pos-total"><span>Total</span><strong data-cart-total>₹0</strong></div>
    </div>

    <div class="pos-payment-methods" role="group" aria-label="Payment method">
        <button type="button" class="is-active" data-payment-method="cash">Cash</button>
        <button type="button" data-payment-method="card">Card</button>
        <button type="button" data-payment-method="upi">UPI</button>
    </div>

    <button type="submit" class="btn pos-pay-button" data-complete-sale disabled>
        <span>Complete sale</span>
        <strong data-pay-total>₹0</strong>
    </button>
</form>
