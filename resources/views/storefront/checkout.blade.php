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

    <div class="checkout-layout" id="checkoutMain" @if (session('order_number')) style="display: none;" @endif>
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
          <div class="account-callout">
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
              <span>
                <input type="radio" name="delivery_method" value="prepaid" checked>
                @if ($razorpayEnabled)
                  Pay Online (UPI, Card, NetBanking · Razorpay)
                @else
                  Prepaid (Razorpay)
                @endif
              </span>
              <strong id="expressCostLabel">Free</strong>
            </label>
            <label class="radio-card">
              <span><input type="radio" name="delivery_method" value="cod"> Cash on Delivery (3–5 Days)</span>
              <strong>Free</strong>
            </label>
          </div>

          <div id="checkoutPaymentError" class="account-error" role="alert" hidden style="margin-top: 16px;"></div>

          <button type="submit" id="checkoutSubmitButton" class="btn btn-primary btn-block" style="margin-top: 20px;">
            {{ $razorpayEnabled ? 'Pay Now with Razorpay' : 'Place Cash on Delivery Order' }}
          </button>
          <p id="checkoutPaymentStatus" role="status" style="margin-top: 12px;"></p>
          <p id="checkoutPaymentNote" style="font-size: 0.78rem; color: var(--ink-muted); text-align: center; margin-top: 12px;">
            Prepaid orders are paid securely through Razorpay. Cash on Delivery orders are recorded without online payment.
          </p>
          @error('payment')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
          @error('promo_code')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
          @error('cart')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
        </form>
      </section>

      <!-- Order Summary -->
      <aside class="checkout-panel" style="background-color: var(--bg-muted);">
        <h2>Order Summary</h2>
        <div id="checkoutItems" style="display:flex; flex-direction:column; gap: 14px; margin-bottom: 20px;"></div>

        <div class="summary-line"><span>Subtotal</span><span id="coSubtotal">₹0</span></div>
        <div class="summary-line" id="checkoutDiscountRow" style="display:none; color: var(--accent-sage);"><span id="checkoutDiscountLabel">Promo</span><span id="coDiscount">−₹0</span></div>
        <div class="summary-line"><span>Prepaid Shipping</span><span id="coShipping">Free</span></div>
        <div class="summary-line"><span>GST</span><span id="coTax">Included in prices</span></div>
        <div class="summary-line total" style="border-top: 1px solid var(--border-medium); padding-top: 12px;">
          <span>Total</span>
          <span id="coTotal">₹0</span>
        </div>
      </aside>
    </div>
@endsection

@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    const orderConfirmed = @json((bool) session('order_number'));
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
            <img src="${item.image}" alt="${item.name}" loading="lazy" decoding="async" style="width:64px; height:68px;">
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
      const discount = Math.min(subtotal, Number(StoreState.promoDiscount || 0));
      const shipping = 0;
      const total = Math.max(0, subtotal - discount);
      document.getElementById('coSubtotal').textContent = formatPrice(subtotal);
      const discountRow = document.getElementById('checkoutDiscountRow');
      if (discountRow) {
        discountRow.style.display = discount > 0 ? 'flex' : 'none';
        document.getElementById('checkoutDiscountLabel').textContent = `Promo (${StoreState.promo})`;
        document.getElementById('coDiscount').textContent = `−${formatPrice(discount)}`;
      }
      document.getElementById('coShipping').textContent = shipping === 0 ? 'Free' : formatPrice(shipping);
      document.getElementById('expressCostLabel').textContent = shipping === 0 ? 'Free' : formatPrice(shipping);
      document.getElementById('coTax').textContent = 'Included in prices';
      document.getElementById('coTotal').textContent = formatPrice(total);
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
      const savedAddressSelect = document.getElementById('savedAddressSelect');
      savedAddressSelect?.addEventListener('change', (event) => {
        const selected = event.target.selectedOptions[0];
        if (!selected || !selected.value) return;
        document.getElementById('address').value = selected.dataset.address || '';
        document.getElementById('city').value = selected.dataset.city || '';
        document.getElementById('postal').value = selected.dataset.postal || '';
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
