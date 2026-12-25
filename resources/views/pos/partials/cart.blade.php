<form class="pos-cart" aria-label="Current sale" method="POST" action="{{ route('pos.sales.store') }}" data-pos-sale-form>
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
    <input type="hidden" name="items" value="{{ old('items', '') }}" data-sale-items>
    <input type="hidden" name="payment_method" value="cash" data-selected-payment>
    @if ($staffUser->hasPermission(App\Enums\UserPermission::ApplyDiscounts))
        <div class="pos-discount-controls">
            <label for="posDiscountType">Admin discount</label>
            <div class="pos-discount-inputs">
                <select id="posDiscountType" name="discount_type" class="form-select" data-discount-type>
                    <option value="fixed" @selected(old('discount_type', 'fixed') === 'fixed')>Fixed ₹</option>
                    <option value="percentage" @selected(old('discount_type') === 'percentage')>Percentage %</option>
                </select>
                <input type="number" name="discount_value" class="form-control" data-discount-value min="0" step="0.01" value="{{ old('discount_value', '0') }}" aria-label="Admin discount amount or percentage">
            </div>
            @error('discount_value')<span class="pos-discount-error">{{ $message }}</span>@enderror
            @error('discount_type')<span class="pos-discount-error">{{ $message }}</span>@enderror
        </div>
    @endif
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
        <div><span>Discount</span><strong data-cart-discount>₹0.00</strong></div>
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
