@extends('layouts.storefront')

@section('title', 'My Account — Gurniwaz Boutique')
@section('main-class', 'container')

@php
    $addressErrorFields = ['label', 'recipient_name', 'phone', 'country', 'address_line_1', 'address_line_2', 'city', 'state', 'postal_code'];
    $hasAddressFormErrors = $errors->hasAny($addressErrorFields);
@endphp

@section('content')
    <div class="account-page">
        <div class="policy-hero-banner account-banner">
            <div>
                <span class="eyebrow">My Account</span>
                <h1 class="section-heading">Hello, {{ $customer->first_name }}</h1>
                <p>Manage your contact details, saved delivery addresses, and orders with Gurniwaz Boutique.</p>
            </div>
            <div class="account-header-actions">
                <a href="{{ route('storefront.checkout') }}" class="btn btn-outline-light btn-sm">Go to Checkout</a>
                <form method="POST" action="{{ route('customer.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-light-solid btn-sm">Sign Out</button>
                </form>
            </div>
        </div>

        @if (session('status'))
            <div class="account-status" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="account-error" role="alert">
                Please check the highlighted fields below and try again.
            </div>
        @endif

        <div class="account-grid">
            <section class="checkout-panel">
                <div class="account-panel-head">
                    <span class="eyebrow">Personal Info</span>
                    <h2>Your Profile</h2>
                    <p class="account-panel-sub">Update your name, email address, or phone number.</p>
                </div>
                <form method="POST" action="{{ route('customer.profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="profile_first_name">First Name</label>
                            <input type="text" id="profile_first_name" name="first_name" value="{{ old('first_name', $customer->first_name) }}" required maxlength="100">
                            @error('first_name')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field">
                            <label for="profile_last_name">Last Name</label>
                            <input type="text" id="profile_last_name" name="last_name" value="{{ old('last_name', $customer->last_name) }}" required maxlength="100">
                            @error('last_name')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field full">
                            <label for="profile_email">Email Address</label>
                            <input type="email" id="profile_email" name="email" value="{{ old('email', $customer->email) }}" required maxlength="255">
                            @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field full">
                            <label for="profile_phone">Phone / WhatsApp Number</label>
                            <input type="text" id="profile_phone" name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="30" placeholder="+91 98765 43210">
                            @error('phone')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 18px;">Save Changes</button>
                </form>
            </section>

            <section class="checkout-panel">
                <div class="account-panel-head">
                    <span class="eyebrow">Order History</span>
                    <h2>Your Orders</h2>
                    <p class="account-panel-sub">Track current orders or revisit past purchases.</p>
                </div>
                @if ($orders->isEmpty())
                    <p style="color: var(--ink-muted); margin-bottom: 16px;">You haven't placed an order yet. Explore our latest suits and festive outfits whenever you're ready.</p>
                    <a href="{{ route('storefront.collections') }}" class="btn btn-outline btn-sm">Browse Collections</a>
                @else
                    <div class="account-order-list">
                        @foreach ($orders as $order)
                            <article class="account-order-row">
                                <div>
                                    <div class="account-order-title-row">
                                        <strong>{{ $order->order_number }}</strong>
                                        <span class="account-badge">{{ ucfirst($order->status) }}</span>
                                    </div>
                                    <div class="account-muted-meta">
                                        {{ $order->created_at?->format('d M Y') }} · {{ $order->items_count }} item(s)
                                    </div>
                                </div>
                                <div class="account-order-right">
                                    <strong>₹{{ number_format((float) $order->total, 2) }}</strong>
                                    <a href="{{ route('customer.orders.show', $order) }}" class="btn btn-outline btn-sm">View</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    @if ($orders->hasPages())
                        <div style="margin-top: 16px;">{{ $orders->links() }}</div>
                    @endif
                @endif
            </section>
        </div>

        <section class="checkout-panel" style="margin-top: 24px;">
            <div class="account-section-top">
                <div>
                    <span class="eyebrow">Delivery Book</span>
                    <h2 style="margin-bottom: 4px;">Saved Addresses</h2>
                    <p style="color: var(--ink-muted); margin: 0; font-size: 0.9rem;">{{ $customer->addresses->count() }} of 10 addresses saved.</p>
                </div>
            </div>

            <div class="account-address-grid">
                @forelse ($customer->addresses as $address)
                    <article class="account-address-card">
                        <div class="account-address-head">
                            <strong>{{ $address->label ?: 'Saved Address' }}</strong>
                            <div class="account-badges">
                                @if ($address->is_default_shipping)<span class="account-badge">Default Shipping</span>@endif
                                @if ($address->is_default_billing)<span class="account-badge">Default Billing</span>@endif
                            </div>
                        </div>
                        <p class="account-address-body">
                            <strong>{{ $address->recipient_name }}</strong><br>
                            {{ $address->address_line_1 }}<br>
                            @if ($address->address_line_2){{ $address->address_line_2 }}<br>@endif
                            {{ $address->city }}, {{ $address->state }} {{ $address->postal_code }}<br>
                            {{ $address->country }}
                            @if ($address->phone)<br>{{ $address->phone }}@endif
                        </p>

                        <div class="account-address-actions">
                            <details class="account-details">
                                <summary class="account-link">Edit</summary>
                                <form method="POST" action="{{ route('customer.addresses.update', $address) }}" style="margin-top: 14px;">
                                    @csrf
                                    @method('PUT')
                                    <div class="form-grid">
                                        <div class="form-field">
                                            <label>Label</label>
                                            <input type="text" name="label" value="{{ $address->label }}" maxlength="60">
                                        </div>
                                        <div class="form-field">
                                            <label>Recipient Name</label>
                                            <input type="text" name="recipient_name" value="{{ $address->recipient_name }}" required maxlength="200">
                                        </div>
                                        <div class="form-field">
                                            <label>Phone</label>
                                            <input type="text" name="phone" value="{{ $address->phone }}" maxlength="30">
                                        </div>
                                        <div class="form-field">
                                            <label>Country</label>
                                            <input type="text" name="country" value="{{ $address->country }}" required maxlength="120">
                                        </div>
                                        <div class="form-field full">
                                            <label>Address Line 1</label>
                                            <input type="text" name="address_line_1" value="{{ $address->address_line_1 }}" required maxlength="255">
                                        </div>
                                        <div class="form-field full">
                                            <label>Address Line 2</label>
                                            <input type="text" name="address_line_2" value="{{ $address->address_line_2 }}" maxlength="255">
                                        </div>
                                        <div class="form-field">
                                            <label>City</label>
                                            <input type="text" name="city" value="{{ $address->city }}" required maxlength="120">
                                        </div>
                                        <div class="form-field">
                                            <label>State</label>
                                            <input type="text" name="state" value="{{ $address->state }}" required maxlength="120">
                                        </div>
                                        <div class="form-field full">
                                            <label>Postal Code</label>
                                            <input type="text" name="postal_code" value="{{ $address->postal_code }}" required maxlength="20">
                                        </div>
                                        <div class="form-field full">
                                            <label class="account-checkbox">
                                                <input type="checkbox" name="is_default_shipping" value="1" @checked($address->is_default_shipping)>
                                                <span>Default shipping address</span>
                                            </label>
                                            <label class="account-checkbox" style="margin-top: 6px;">
                                                <input type="checkbox" name="is_default_billing" value="1" @checked($address->is_default_billing)>
                                                <span>Default billing address</span>
                                            </label>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm" style="margin-top: 12px;">Update Address</button>
                                </form>
                            </details>

                            <form method="POST" action="{{ route('customer.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this saved address?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="account-danger-link">Remove</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p style="color: var(--ink-muted); margin: 0;">No addresses saved yet. Add one below for quicker checkout next time.</p>
                @endforelse
            </div>

            @if ($customer->addresses->count() < 10)
                <hr class="account-divider">
                <details class="account-collapsible" @if ($hasAddressFormErrors) open @endif>
                    <summary class="btn btn-outline btn-sm">+ Add New Address</summary>
                    <form method="POST" action="{{ route('customer.addresses.store') }}" style="margin-top: 18px;">
                        @csrf
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="addr_label">Label (e.g. Home, Office)</label>
                                <input type="text" id="addr_label" name="label" value="{{ old('label') }}" maxlength="60">
                                @error('label')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field">
                                <label for="addr_recipient">Recipient Name</label>
                                <input type="text" id="addr_recipient" name="recipient_name" value="{{ old('recipient_name', $customer->fullName()) }}" required maxlength="200">
                                @error('recipient_name')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field">
                                <label for="addr_phone">Phone (optional)</label>
                                <input type="text" id="addr_phone" name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="30">
                                @error('phone')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field">
                                <label for="addr_country">Country</label>
                                <input type="text" id="addr_country" name="country" value="{{ old('country', 'India') }}" required maxlength="120">
                                @error('country')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field full">
                                <label for="addr_line_1">Address Line 1</label>
                                <input type="text" id="addr_line_1" name="address_line_1" value="{{ old('address_line_1') }}" required maxlength="255">
                                @error('address_line_1')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field full">
                                <label for="addr_line_2">Address Line 2 (optional)</label>
                                <input type="text" id="addr_line_2" name="address_line_2" value="{{ old('address_line_2') }}" maxlength="255">
                                @error('address_line_2')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field">
                                <label for="addr_city">City</label>
                                <input type="text" id="addr_city" name="city" value="{{ old('city') }}" required maxlength="120">
                                @error('city')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field">
                                <label for="addr_state">State</label>
                                <input type="text" id="addr_state" name="state" value="{{ old('state') }}" required maxlength="120">
                                @error('state')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field">
                                <label for="addr_postal">PIN / Postal Code</label>
                                <input type="text" id="addr_postal" name="postal_code" value="{{ old('postal_code') }}" required maxlength="20">
                                @error('postal_code')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-field full">
                                <label class="account-checkbox">
                                    <input type="checkbox" name="is_default_shipping" value="1" @checked(old('is_default_shipping'))>
                                    <span>Set as default shipping address</span>
                                </label>
                                <label class="account-checkbox" style="margin-top: 6px;">
                                    <input type="checkbox" name="is_default_billing" value="1" @checked(old('is_default_billing'))>
                                    <span>Set as default billing address</span>
                                </label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" style="margin-top: 18px;">Save Address</button>
                    </form>
                </details>
            @endif
        </section>

        <section class="checkout-panel account-danger-panel" style="margin-top: 24px;">
            <div class="account-panel-head" style="margin-bottom: 10px;">
                <span class="eyebrow">Account Closure</span>
                <h2>Close Your Account</h2>
                <p class="account-panel-sub">Want to close your account? This permanently removes your personal details, saved addresses, and sign-in access while keeping past order invoices anonymized.</p>
            </div>
            <details class="account-collapsible" @if ($errors->has('current_password')) open @endif>
                <summary class="account-danger-link">Request account closure</summary>
                <form method="POST" action="{{ route('customer.anonymize') }}" onsubmit="return confirm('Close your account permanently? You will be signed out immediately.');" style="margin-top: 14px;">
                    @csrf
                    <div class="form-grid" style="max-width: 420px;">
                        <div class="form-field full">
                            <label for="anonymize_password">Confirm Current Password</label>
                            <input type="password" id="anonymize_password" name="current_password" required autocomplete="current-password">
                            @error('current_password')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="margin-top: 14px; border-color: #9e2a2b; color: #9e2a2b;">
                        Close My Account
                    </button>
                </form>
            </details>
        </section>
    </div>
@endsection
