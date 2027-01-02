@extends('layouts.storefront')

@section('title', 'My Account — Gurniwaz Boutique')
@section('main-class', 'container')

@php
    $addressErrorFields = ['label', 'recipient_name', 'phone', 'country', 'address_line_1', 'address_line_2', 'city', 'state', 'postal_code'];
    $requestedSection = old('_account_section') ?: session('account_tab') ?: request()->query('tab');
    $editingAddressId = old('_editing_address_id');
    $hasAddAddressErrors = (($requestedSection === 'addresses' && $errors->any()) || $errors->hasAny($addressErrorFields)) && ! $editingAddressId;

    if (! in_array($requestedSection, ['overview', 'orders', 'profile', 'addresses', 'privacy'], true)) {
        if ($errors->has('current_password')) {
            $requestedSection = 'privacy';
        } elseif ($errors->hasAny($addressErrorFields)) {
            $requestedSection = 'addresses';
        } elseif ($errors->any()) {
            $requestedSection = 'profile';
        } elseif (request()->has('page')) {
            $requestedSection = 'orders';
        } else {
            $requestedSection = 'overview';
        }
    }

    $initials = strtoupper(
        mb_substr((string) $customer->first_name, 0, 1).
        mb_substr((string) $customer->last_name, 0, 1)
    ) ?: 'G';
@endphp

@section('content')
    <div class="account-page ecom-account-page">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('storefront.home') }}">Home</a>
            <span>/</span>
            <span style="color: var(--ink-primary);">My Account</span>
        </nav>

        @if (session('status'))
            <div class="account-status" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="account-error" role="alert">
                Please check the highlighted fields below and try again.
            </div>
        @endif

        <div class="ecom-account-layout">
            <!-- Left Navigation Sidebar (Flipkart / Amazon style) -->
            <aside class="ecom-account-sidebar" aria-label="Account sections">
                <div class="checkout-panel ecom-user-card">
                    <div class="ecom-avatar" aria-hidden="true">{{ $initials }}</div>
                    <div class="ecom-user-meta">
                        <span class="ecom-user-greeting">Hello,</span>
                        <strong class="ecom-user-name">{{ $customer->fullName() }}</strong>
                        <span class="ecom-user-email">{{ $customer->email }}</span>
                    </div>
                </div>

                <nav class="checkout-panel ecom-sidebar-nav">
                    <div class="ecom-nav-group">
                        <span class="ecom-nav-group-label">Account Hub</span>
                        <button type="button" class="ecom-nav-item {{ $requestedSection === 'overview' ? 'is-active' : '' }}" data-account-tab="overview">
                            <span class="ecom-nav-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            </span>
                            <span>Account Overview</span>
                        </button>
                        <button type="button" class="ecom-nav-item {{ $requestedSection === 'orders' ? 'is-active' : '' }}" data-account-tab="orders">
                            <span class="ecom-nav-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                            </span>
                            <span>My Orders</span>
                            <span class="ecom-nav-count">{{ $orders->total() }}</span>
                        </button>
                    </div>

                    <div class="ecom-nav-group">
                        <span class="ecom-nav-group-label">Account Settings</span>
                        <button type="button" class="ecom-nav-item {{ $requestedSection === 'profile' ? 'is-active' : '' }}" data-account-tab="profile">
                            <span class="ecom-nav-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </span>
                            <span>Profile Information</span>
                        </button>
                        <button type="button" class="ecom-nav-item {{ $requestedSection === 'addresses' ? 'is-active' : '' }}" data-account-tab="addresses">
                            <span class="ecom-nav-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            </span>
                            <span>Manage Addresses</span>
                            <span class="ecom-nav-count">{{ $customer->addresses->count() }}</span>
                        </button>
                        <button type="button" class="ecom-nav-item {{ $requestedSection === 'privacy' ? 'is-active' : '' }}" data-account-tab="privacy">
                            <span class="ecom-nav-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </span>
                            <span>Account Privacy</span>
                        </button>
                    </div>

                    <div class="ecom-nav-group">
                        <span class="ecom-nav-group-label">Quick Actions</span>
                        <a href="{{ route('storefront.checkout') }}" class="ecom-nav-item">
                            <span class="ecom-nav-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                            </span>
                            <span>Go to Checkout</span>
                        </a>
                        <a href="{{ route('storefront.contact') }}" class="ecom-nav-item">
                            <span class="ecom-nav-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            </span>
                            <span>Help &amp; Support</span>
                        </a>
                        <form method="POST" action="{{ route('customer.logout') }}">
                            @csrf
                            <button type="submit" class="ecom-nav-item ecom-nav-logout">
                                <span class="ecom-nav-icon" aria-hidden="true">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                </span>
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </div>
                </nav>
            </aside>

            <!-- Right Main Workspace -->
            <div class="ecom-account-main">
                <!-- TAB 1: OVERVIEW (Amazon-style Quick Hub Cards + Recent Orders) -->
                <section class="ecom-tab-panel {{ $requestedSection === 'overview' ? 'is-active' : '' }}" data-account-panel="overview">
                    <div class="checkout-panel ecom-section-card">
                        <div class="ecom-section-header">
                            <div>
                                <span class="eyebrow">Your Account</span>
                                <h1>Welcome back, {{ $customer->first_name }}</h1>
                                <p>Account ID: <strong>{{ $customer->public_id }}</strong> · Quick access to your orders, addresses, and saved details.</p>
                            </div>
                            <a href="{{ route('storefront.collections') }}" class="btn btn-primary btn-sm">Shop Collections</a>
                        </div>

                        <div class="ecom-hub-grid">
                            <button type="button" class="ecom-hub-tile" data-account-tab="orders">
                                <span class="ecom-hub-icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                                </span>
                                <div>
                                    <strong>Your Orders</strong>
                                    <span>Track shipments, view items, or check past orders ({{ $orders->total() }})</span>
                                </div>
                            </button>

                            <button type="button" class="ecom-hub-tile" data-account-tab="profile">
                                <span class="ecom-hub-icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                </span>
                                <div>
                                    <strong>Profile &amp; Login</strong>
                                    <span>Edit your name, email address, and WhatsApp phone number</span>
                                </div>
                            </button>

                            <button type="button" class="ecom-hub-tile" data-account-tab="addresses">
                                <span class="ecom-hub-icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                </span>
                                <div>
                                    <strong>Your Addresses</strong>
                                    <span>Manage saved delivery addresses and defaults ({{ $customer->addresses->count() }}/10)</span>
                                </div>
                            </button>

                            <a href="{{ route('storefront.contact') }}" class="ecom-hub-tile">
                                <span class="ecom-hub-icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                </span>
                                <div>
                                    <strong>Customer Support</strong>
                                    <span>Need sizing help, stitching advice, or order support? Message us</span>
                                </div>
                            </a>
                        </div>
                    </div>

                    <!-- Recent Orders Preview -->
                    <div class="checkout-panel ecom-section-card" style="margin-top: 22px;">
                        <div class="ecom-section-header">
                            <div>
                                <span class="eyebrow">Recent Activity</span>
                                <h2>Recent Orders</h2>
                            </div>
                            @if ($orders->isNotEmpty())
                                <button type="button" class="btn btn-secondary btn-sm" data-account-tab="orders">View All Orders</button>
                            @endif
                        </div>

                        @if ($orders->isEmpty())
                            <div class="ecom-empty-state">
                                <p>You have not placed any orders yet. Explore our latest Punjabi suits, velvet sets, and festive outfits.</p>
                                <a href="{{ route('storefront.collections') }}" class="btn btn-primary btn-sm">Start Shopping</a>
                            </div>
                        @else
                            <div class="ecom-order-cards">
                                @foreach ($orders->take(3) as $order)
                                    <article class="ecom-order-card">
                                        <div class="ecom-order-card-head">
                                            <div>
                                                <span class="ecom-order-label">Order Placed</span>
                                                <strong>{{ $order->created_at?->format('d M Y') }}</strong>
                                            </div>
                                            <div>
                                                <span class="ecom-order-label">Total</span>
                                                <strong>₹{{ number_format((float) $order->total, 2) }}</strong>
                                            </div>
                                            <div>
                                                <span class="ecom-order-label">Order #</span>
                                                <strong>{{ $order->order_number }}</strong>
                                            </div>
                                            <div class="ecom-order-head-actions">
                                                <span class="ecom-status-pill ecom-status-{{ strtolower((string) $order->status) }}">{{ ucfirst($order->status) }}</span>
                                                <a href="{{ route('customer.orders.show', $order) }}" class="btn btn-secondary btn-sm">View Details</a>
                                            </div>
                                        </div>
                                        <div class="ecom-order-card-body">
                                            @if ($order->relationLoaded('items') && $order->items->isNotEmpty())
                                                <ul class="ecom-order-items-preview">
                                                    @foreach ($order->items->take(3) as $item)
                                                        <li>
                                                            <span>{{ $item->product_name }}@if ($item->variant) ({{ $item->variant }})@endif</span>
                                                            <span class="account-muted-meta">Qty {{ $item->quantity }} · ₹{{ number_format((float) $item->line_total, 2) }}</span>
                                                        </li>
                                                    @endforeach
                                                    @if ($order->items_count > 3)
                                                        <li class="account-muted-meta">+ {{ $order->items_count - 3 }} more item(s)</li>
                                                    @endif
                                                </ul>
                                            @else
                                                <p class="account-muted-meta" style="margin: 0;">{{ $order->items_count }} item(s) in this order.</p>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                <!-- TAB 2: MY ORDERS -->
                <section class="ecom-tab-panel {{ $requestedSection === 'orders' ? 'is-active' : '' }}" data-account-panel="orders">
                    <div class="checkout-panel ecom-section-card">
                        <div class="ecom-section-header">
                            <div>
                                <span class="eyebrow">Order History</span>
                                <h2>My Orders ({{ $orders->total() }})</h2>
                                <p>Review every order placed with your Gurniwaz Boutique account.</p>
                            </div>
                            <a href="{{ route('storefront.collections') }}" class="btn btn-secondary btn-sm">Continue Shopping</a>
                        </div>

                        @if ($orders->isEmpty())
                            <div class="ecom-empty-state">
                                <p>No orders found for this account yet.</p>
                                <a href="{{ route('storefront.collections') }}" class="btn btn-primary btn-sm">Explore Collections</a>
                            </div>
                        @else
                            <div class="ecom-order-cards">
                                @foreach ($orders as $order)
                                    <article class="ecom-order-card">
                                        <div class="ecom-order-card-head">
                                            <div>
                                                <span class="ecom-order-label">Order Placed</span>
                                                <strong>{{ $order->created_at?->format('d M Y') }}</strong>
                                            </div>
                                            <div>
                                                <span class="ecom-order-label">Total</span>
                                                <strong>₹{{ number_format((float) $order->total, 2) }}</strong>
                                            </div>
                                            <div>
                                                <span class="ecom-order-label">Order #</span>
                                                <strong>{{ $order->order_number }}</strong>
                                            </div>
                                            <div class="ecom-order-head-actions">
                                                <span class="ecom-status-pill ecom-status-{{ strtolower((string) $order->status) }}">{{ ucfirst($order->status) }}</span>
                                                <a href="{{ route('customer.orders.show', $order) }}" class="btn btn-primary btn-sm">Order Details</a>
                                            </div>
                                        </div>
                                        <div class="ecom-order-card-body">
                                            @if ($order->relationLoaded('items') && $order->items->isNotEmpty())
                                                <ul class="ecom-order-items-preview">
                                                    @foreach ($order->items as $item)
                                                        <li>
                                                            <span>{{ $item->product_name }}@if ($item->variant) ({{ $item->variant }})@endif</span>
                                                            <span class="account-muted-meta">Qty {{ $item->quantity }} · ₹{{ number_format((float) $item->line_total, 2) }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="account-muted-meta" style="margin: 0;">{{ $order->items_count }} item(s)</p>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            @if ($orders->hasPages())
                                <div style="margin-top: 18px;">{{ $orders->appends(['tab' => 'orders'])->links() }}</div>
                            @endif
                        @endif
                    </div>
                </section>

                <!-- TAB 3: PROFILE INFORMATION -->
                <section class="ecom-tab-panel {{ $requestedSection === 'profile' ? 'is-active' : '' }}" data-account-panel="profile">
                    <div class="checkout-panel ecom-section-card">
                        <div class="ecom-section-header">
                            <div>
                                <span class="eyebrow">Personal Details</span>
                                <h2>Profile Information</h2>
                                <p>Keep your name, email address, and contact phone up to date.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('customer.profile.update') }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_account_section" value="profile">
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="profile_first_name">First Name</label>
                                    <input type="text" id="profile_first_name" name="first_name" value="{{ old('first_name', $customer->first_name) }}" required maxlength="100" class="{{ $requestedSection === 'profile' && $errors->has('first_name') ? 'is-invalid' : '' }}">
                                    @if ($requestedSection === 'profile')@error('first_name')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                </div>
                                <div class="form-field">
                                    <label for="profile_last_name">Last Name</label>
                                    <input type="text" id="profile_last_name" name="last_name" value="{{ old('last_name', $customer->last_name) }}" required maxlength="100" class="{{ $requestedSection === 'profile' && $errors->has('last_name') ? 'is-invalid' : '' }}">
                                    @if ($requestedSection === 'profile')@error('last_name')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                </div>
                                <div class="form-field">
                                    <label for="profile_email">Email Address</label>
                                    <input type="email" id="profile_email" name="email" value="{{ old('email', $customer->email) }}" required maxlength="255" class="{{ $requestedSection === 'profile' && $errors->has('email') ? 'is-invalid' : '' }}">
                                    @if ($requestedSection === 'profile')@error('email')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                </div>
                                <div class="form-field">
                                    <label for="profile_phone">Phone / WhatsApp Number</label>
                                    <input type="text" id="profile_phone" name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="30" placeholder="+91 98765 43210" class="{{ $requestedSection === 'profile' && $errors->has('phone') ? 'is-invalid' : '' }}">
                                    @if ($requestedSection === 'profile')@error('phone')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" style="margin-top: 20px;">Save Profile Changes</button>
                        </form>
                    </div>
                </section>

                <!-- TAB 4: MANAGE ADDRESSES -->
                <section class="ecom-tab-panel {{ $requestedSection === 'addresses' ? 'is-active' : '' }}" data-account-panel="addresses">
                    <div class="checkout-panel ecom-section-card">
                        <div class="ecom-section-header">
                            <div>
                                <span class="eyebrow">Address Book</span>
                                <h2>Manage Addresses</h2>
                                <p>{{ $customer->addresses->count() }} of 10 saved delivery addresses.</p>
                            </div>
                        </div>

                        <div class="account-address-grid">
                            @if ($customer->addresses->count() < 10)
                                <details class="ecom-add-address-card" @if ($hasAddAddressErrors) open @endif>
                                    <summary class="ecom-add-address-trigger">
                                        <span class="ecom-add-plus" aria-hidden="true">+</span>
                                        <strong>Add a New Address</strong>
                                        <span>Save a shipping or billing address</span>
                                    </summary>
                                    <form method="POST" action="{{ route('customer.addresses.store') }}" class="ecom-add-address-form">
                                        @csrf
                                        <input type="hidden" name="_account_section" value="addresses">
                                        <div class="form-grid">
                                            <div class="form-field">
                                                <label for="addr_label">Label (e.g. Home, Office)</label>
                                                <input type="text" id="addr_label" name="label" value="{{ $hasAddAddressErrors ? old('label') : '' }}" maxlength="60" class="{{ $hasAddAddressErrors && $errors->has('label') ? 'is-invalid' : '' }}">
                                                @if ($hasAddAddressErrors)@error('label')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                            </div>
                                            <div class="form-field">
                                                <label for="addr_recipient">Recipient Name</label>
                                                <input type="text" id="addr_recipient" name="recipient_name" value="{{ $hasAddAddressErrors ? old('recipient_name', $customer->fullName()) : $customer->fullName() }}" required maxlength="200" class="{{ $hasAddAddressErrors && $errors->has('recipient_name') ? 'is-invalid' : '' }}">
                                                @if ($hasAddAddressErrors)@error('recipient_name')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                            </div>
                                            <div class="form-field">
                                                <label for="addr_phone">Phone (optional)</label>
                                                <input type="text" id="addr_phone" name="phone" value="{{ $hasAddAddressErrors ? old('phone', $customer->phone) : $customer->phone }}" maxlength="30" class="{{ $hasAddAddressErrors && $errors->has('phone') ? 'is-invalid' : '' }}">
                                                @if ($hasAddAddressErrors)@error('phone')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                            </div>
                                            <div class="form-field">
                                                <label for="addr_country">Country</label>
                                                <input type="text" id="addr_country" name="country" value="{{ $hasAddAddressErrors ? old('country', 'India') : 'India' }}" required maxlength="120" class="{{ $hasAddAddressErrors && $errors->has('country') ? 'is-invalid' : '' }}">
                                                @if ($hasAddAddressErrors)@error('country')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                            </div>
                                            <div class="form-field full">
                                                <label for="addr_line_1">Address Line 1</label>
                                                <input type="text" id="addr_line_1" name="address_line_1" value="{{ $hasAddAddressErrors ? old('address_line_1') : '' }}" required maxlength="255" class="{{ $hasAddAddressErrors && $errors->has('address_line_1') ? 'is-invalid' : '' }}">
                                                @if ($hasAddAddressErrors)@error('address_line_1')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                            </div>
                                            <div class="form-field full">
                                                <label for="addr_line_2">Address Line 2 (optional)</label>
                                                <input type="text" id="addr_line_2" name="address_line_2" value="{{ $hasAddAddressErrors ? old('address_line_2') : '' }}" maxlength="255" class="{{ $hasAddAddressErrors && $errors->has('address_line_2') ? 'is-invalid' : '' }}">
                                                @if ($hasAddAddressErrors)@error('address_line_2')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                            </div>
                                            <div class="form-field">
                                                <label for="addr_city">City</label>
                                                <input type="text" id="addr_city" name="city" value="{{ $hasAddAddressErrors ? old('city') : '' }}" required maxlength="120" class="{{ $hasAddAddressErrors && $errors->has('city') ? 'is-invalid' : '' }}">
                                                @if ($hasAddAddressErrors)@error('city')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                            </div>
                                            <div class="form-field">
                                                <label for="addr_state">State</label>
                                                <input type="text" id="addr_state" name="state" value="{{ $hasAddAddressErrors ? old('state') : '' }}" required maxlength="120" class="{{ $hasAddAddressErrors && $errors->has('state') ? 'is-invalid' : '' }}">
                                                @if ($hasAddAddressErrors)@error('state')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                            </div>
                                            <div class="form-field full">
                                                <label for="addr_postal">PIN / Postal Code</label>
                                                <input type="text" id="addr_postal" name="postal_code" value="{{ $hasAddAddressErrors ? old('postal_code') : '' }}" required maxlength="20" class="{{ $hasAddAddressErrors && $errors->has('postal_code') ? 'is-invalid' : '' }}">
                                                @if ($hasAddAddressErrors)@error('postal_code')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                            </div>
                                            <div class="form-field full">
                                                <label class="account-checkbox">
                                                    <input type="checkbox" name="is_default_shipping" value="1" @checked($hasAddAddressErrors && old('is_default_shipping'))>
                                                    <span>Set as default shipping address</span>
                                                </label>
                                                <label class="account-checkbox" style="margin-top: 6px;">
                                                    <input type="checkbox" name="is_default_billing" value="1" @checked($hasAddAddressErrors && old('is_default_billing'))>
                                                    <span>Set as default billing address</span>
                                                </label>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm" style="margin-top: 14px;">Save Address</button>
                                    </form>
                                </details>
                            @endif

                            @foreach ($customer->addresses as $address)
                                @php($isEditingThisAddress = (string) $editingAddressId === (string) $address->getKey() && $errors->any())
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
                                        <details class="account-details" @if ($isEditingThisAddress) open @endif>
                                            <summary class="account-link">Edit</summary>
                                            <form method="POST" action="{{ route('customer.addresses.update', $address) }}" style="margin-top: 14px;">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="_account_section" value="addresses">
                                                <input type="hidden" name="_editing_address_id" value="{{ $address->getKey() }}">
                                                <div class="form-grid">
                                                    <div class="form-field">
                                                        <label>Label</label>
                                                        <input type="text" name="label" value="{{ $isEditingThisAddress ? old('label', $address->label) : $address->label }}" maxlength="60" class="{{ $isEditingThisAddress && $errors->has('label') ? 'is-invalid' : '' }}">
                                                        @if ($isEditingThisAddress)@error('label')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                                    </div>
                                                    <div class="form-field">
                                                        <label>Recipient Name</label>
                                                        <input type="text" name="recipient_name" value="{{ $isEditingThisAddress ? old('recipient_name', $address->recipient_name) : $address->recipient_name }}" required maxlength="200" class="{{ $isEditingThisAddress && $errors->has('recipient_name') ? 'is-invalid' : '' }}">
                                                        @if ($isEditingThisAddress)@error('recipient_name')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                                    </div>
                                                    <div class="form-field">
                                                        <label>Phone</label>
                                                        <input type="text" name="phone" value="{{ $isEditingThisAddress ? old('phone', $address->phone) : $address->phone }}" maxlength="30" class="{{ $isEditingThisAddress && $errors->has('phone') ? 'is-invalid' : '' }}">
                                                        @if ($isEditingThisAddress)@error('phone')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                                    </div>
                                                    <div class="form-field">
                                                        <label>Country</label>
                                                        <input type="text" name="country" value="{{ $isEditingThisAddress ? old('country', $address->country) : $address->country }}" required maxlength="120" class="{{ $isEditingThisAddress && $errors->has('country') ? 'is-invalid' : '' }}">
                                                        @if ($isEditingThisAddress)@error('country')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                                    </div>
                                                    <div class="form-field full">
                                                        <label>Address Line 1</label>
                                                        <input type="text" name="address_line_1" value="{{ $isEditingThisAddress ? old('address_line_1', $address->address_line_1) : $address->address_line_1 }}" required maxlength="255" class="{{ $isEditingThisAddress && $errors->has('address_line_1') ? 'is-invalid' : '' }}">
                                                        @if ($isEditingThisAddress)@error('address_line_1')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                                    </div>
                                                    <div class="form-field full">
                                                        <label>Address Line 2</label>
                                                        <input type="text" name="address_line_2" value="{{ $isEditingThisAddress ? old('address_line_2', $address->address_line_2) : $address->address_line_2 }}" maxlength="255" class="{{ $isEditingThisAddress && $errors->has('address_line_2') ? 'is-invalid' : '' }}">
                                                        @if ($isEditingThisAddress)@error('address_line_2')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                                    </div>
                                                    <div class="form-field">
                                                        <label>City</label>
                                                        <input type="text" name="city" value="{{ $isEditingThisAddress ? old('city', $address->city) : $address->city }}" required maxlength="120" class="{{ $isEditingThisAddress && $errors->has('city') ? 'is-invalid' : '' }}">
                                                        @if ($isEditingThisAddress)@error('city')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                                    </div>
                                                    <div class="form-field">
                                                        <label>State</label>
                                                        <input type="text" name="state" value="{{ $isEditingThisAddress ? old('state', $address->state) : $address->state }}" required maxlength="120" class="{{ $isEditingThisAddress && $errors->has('state') ? 'is-invalid' : '' }}">
                                                        @if ($isEditingThisAddress)@error('state')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                                    </div>
                                                    <div class="form-field full">
                                                        <label>Postal Code</label>
                                                        <input type="text" name="postal_code" value="{{ $isEditingThisAddress ? old('postal_code', $address->postal_code) : $address->postal_code }}" required maxlength="20" class="{{ $isEditingThisAddress && $errors->has('postal_code') ? 'is-invalid' : '' }}">
                                                        @if ($isEditingThisAddress)@error('postal_code')<small class="text-danger">{{ $message }}</small>@enderror @endif
                                                    </div>
                                                    <div class="form-field full">
                                                        <label class="account-checkbox">
                                                            <input type="checkbox" name="is_default_shipping" value="1" @checked($isEditingThisAddress ? old('is_default_shipping') : $address->is_default_shipping)>
                                                            <span>Default shipping address</span>
                                                        </label>
                                                        <label class="account-checkbox" style="margin-top: 6px;">
                                                            <input type="checkbox" name="is_default_billing" value="1" @checked($isEditingThisAddress ? old('is_default_billing') : $address->is_default_billing)>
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
                            @endforeach
                        </div>
                    </div>
                </section>

                <!-- TAB 5: ACCOUNT PRIVACY & CLOSURE -->
                <section class="ecom-tab-panel {{ $requestedSection === 'privacy' ? 'is-active' : '' }}" data-account-panel="privacy">
                    <div class="checkout-panel ecom-section-card account-danger-panel">
                        <div class="ecom-section-header">
                            <div>
                                <span class="eyebrow">Account Privacy</span>
                                <h2>Close Your Account</h2>
                                <p>Closing your account permanently removes your personal details, saved addresses, and sign-in access. Past order invoices remain anonymized.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('customer.anonymize') }}" onsubmit="return confirm('Close your account permanently? You will be signed out immediately.');">
                            @csrf
                            <input type="hidden" name="_account_section" value="privacy">
                            <div class="form-grid" style="max-width: 420px;">
                                <div class="form-field full">
                                    <label for="anonymize_password">Confirm Current Password</label>
                                    <input type="password" id="anonymize_password" name="current_password" required autocomplete="current-password" class="@error('current_password') is-invalid @enderror">
                                    @error('current_password')<small class="text-danger">{{ $message }}</small>@enderror
                                </div>
                            </div>
                            <button type="submit" class="btn btn-secondary btn-sm" style="margin-top: 16px; border-color: #9e2a2b; color: #9e2a2b;">
                                Permanently Close My Account
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabButtons = document.querySelectorAll('[data-account-tab]');
    const tabPanels = document.querySelectorAll('[data-account-panel]');
    if (!tabButtons.length || !tabPanels.length) return;

    const activateTab = (tabName, updateHash = true) => {
        const hasPanel = Array.from(tabPanels).some((panel) => panel.dataset.accountPanel === tabName);
        if (!hasPanel) return;

        tabPanels.forEach((panel) => {
            panel.classList.toggle('is-active', panel.dataset.accountPanel === tabName);
        });

        tabButtons.forEach((btn) => {
            if (btn.classList.contains('ecom-nav-item')) {
                btn.classList.toggle('is-active', btn.dataset.accountTab === tabName);
            }
        });

        if (updateHash && window.history?.replaceState) {
            window.history.replaceState(null, '', `#${tabName}`);
        }
    };

    tabButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activateTab(button.dataset.accountTab);
            if (window.innerWidth <= 900) {
                document.querySelector('.ecom-account-main')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    const hashTab = window.location.hash.replace('#', '');
    if (hashTab && @json(! session('account_tab') && ! $errors->any() && ! request()->has('page'))) {
        activateTab(hashTab, false);
    }
});
</script>
@endpush
