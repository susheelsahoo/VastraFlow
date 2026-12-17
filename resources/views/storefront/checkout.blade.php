@extends('layouts.storefront')

@section('title', 'Checkout — Gurniwaz')
@section('main-class', 'container')

@section('content')
    <div class="checkout-layout" id="checkoutMain">
      <!-- Shipping & Payment Form -->
      <section class="checkout-panel">
        <span class="eyebrow">Boutique Checkout</span>
        <h2 style="margin-top: 6px;">Delivery &amp; Payment</h2>

        @if ($customer)
          <div class="account-callout">
            <div>
              <strong>Signed in as {{ $customer->fullName() }}</strong>
              <p>{{ $customer->email }}</p>
            </div>
            <a href="{{ route('customer.account') }}" class="btn btn-outline">My Account</a>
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
          <div class="account-callout">
            <div>
              <strong>Checking out as guest</strong>
              <p>Sign in to pre-fill saved addresses and track orders in one place.</p>
            </div>
            <div class="account-callout-actions">
              <a href="{{ route('customer.login') }}" class="btn btn-outline">Sign in</a>
              <a href="{{ route('customer.register') }}" class="btn btn-outline">Create account</a>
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
          <div class="form-grid">
            <div class="form-field full">
              <label for="email">Contact Email / WhatsApp Updates</label>
              <input type="email" id="email" name="email" value="{{ old('email', $customer?->email) }}" required maxlength="254" placeholder="simran.kaur@example.com">
              @error('email')<small class="text-danger">{{ $message }}</small>@enderror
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

          <h3 style="font-family: var(--font-display); font-size: 1.4rem; margin-top: 28px;">Payment &amp; Shipping Method</h3>
          <div class="radio-cards">
            <label class="radio-card">
              <span><input type="radio" name="delivery_method" value="prepaid" checked> Prepaid (payment arranged separately)</span>
              <strong id="expressCostLabel">Free</strong>
            </label>
            <label class="radio-card">
              <span><input type="radio" name="delivery_method" value="cod"> Cash on Delivery (3–5 Days)</span>
              <strong>Free</strong>
            </label>
          </div>

          <button type="submit" class="btn btn-primary btn-block" style="margin-top: 24px;">
            Submit Order
          </button>
          <p style="font-size: 0.78rem; color: var(--ink-muted); text-align: center; margin-top: 12px;">
            This records your order request. Payment is not processed online. Reviews are enabled after the order is marked completed.
          </p>
          @error('cart')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
        </form>
      </section>

      <!-- Order Summary -->
      <aside class="checkout-panel" style="background-color: var(--bg-muted);">
        <h2>Order Summary</h2>
        <div id="checkoutItems" style="display:flex; flex-direction:column; gap: 14px; margin-bottom: 20px;"></div>

        <div class="summary-line"><span>Subtotal</span><span id="coSubtotal">₹0</span></div>
        <div class="summary-line"><span>Prepaid Shipping</span><span id="coShipping">Free</span></div>
        <div class="summary-line"><span>GST</span><span id="coTax">Included in prices</span></div>
        <div class="summary-line total" style="border-top: 1px solid var(--border-medium); padding-top: 12px;">
          <span>Total</span>
          <span id="coTotal">₹0</span>
        </div>
      </aside>
    </div>

    <!-- Order Confirmation Screen (hidden until submit) -->
    @if (session('order_number'))
    <section class="checkout-panel order-confirmed-box" id="orderConfirmedBox" style="max-width: 680px; margin: 48px auto;">
      <div class="order-check-circle">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
      </div>
      <span class="eyebrow">Order Received</span>
      <h1 class="section-heading" style="margin: 10px 0 12px;">Thank you for your order.</h1>
      <p style="color: var(--ink-secondary); max-width: 460px; margin: 0 auto 24px;">
        Your order reference is <strong>{{ session('order_number') }}</strong>. The team will confirm payment and fulfillment. Once the order is marked completed, you can leave a product review using this reference and your checkout email.
      </p>
      <a href="{{ route('storefront.home') }}" class="btn btn-primary">Return to Storefront</a>
    </section>
    @endif
@endsection

@push('scripts')
<script>
    function renderCheckoutSummary() {
      const container = document.getElementById('checkoutItems');
      if (!container) return;

      if (StoreState.cart.length === 0) {
        container.innerHTML = `
          <div style="padding: 18px; background: var(--bg-surface); border-radius: var(--radius-md); text-align:center;">
            <p style="color: var(--ink-muted); margin-bottom: 0;">Your bag is currently empty.</p>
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

      const subtotal = StoreState.cart.reduce((sum, item) => sum + Number(item.price) * Number(item.qty), 0);
      const shipping = 0;
      const total = subtotal;
      document.getElementById('coSubtotal').textContent = formatPrice(subtotal);
      document.getElementById('coShipping').textContent = shipping === 0 ? 'Free' : formatPrice(shipping);
      document.getElementById('expressCostLabel').textContent = shipping === 0 ? 'Free' : formatPrice(shipping);
      document.getElementById('coTax').textContent = 'Included in prices';
      document.getElementById('coTotal').textContent = formatPrice(total);
    }

    document.addEventListener('DOMContentLoaded', () => {
      renderCheckoutSummary();
      const savedAddressSelect = document.getElementById('savedAddressSelect');
      savedAddressSelect?.addEventListener('change', (event) => {
        const selected = event.target.selectedOptions[0];
        if (!selected || !selected.value) return;
        document.getElementById('address').value = selected.dataset.address || '';
        document.getElementById('city').value = selected.dataset.city || '';
        document.getElementById('postal').value = selected.dataset.postal || '';
      });
      document.getElementById('checkoutForm')?.addEventListener('submit', () => {
        document.getElementById('cartPayload').value = JSON.stringify(StoreState.cart.map(item => ({
          id: item.id,
          qty: item.qty,
          variant: item.variant,
          variant_id: item.variantId
        })));
      });
    });
</script>
@endpush
