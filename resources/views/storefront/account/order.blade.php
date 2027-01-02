@extends('layouts.storefront')

@section('title', 'Order ' . $order->order_number . ' — Gurniwaz Boutique')
@section('main-class', 'container')

@php
    $normalizedStatus = strtolower((string) $order->status);
    $statusSteps = ['pending' => 1, 'confirmed' => 2, 'processing' => 2, 'shipped' => 3, 'delivered' => 4, 'fulfilled' => 4];
    $currentStep = $statusSteps[$normalizedStatus] ?? 1;
    $isCancelled = in_array($normalizedStatus, ['cancelled', 'refunded'], true);
@endphp

@section('content')
    <div class="account-page ecom-account-page">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('storefront.home') }}">Home</a>
            <span>/</span>
            <a href="{{ route('customer.account') }}#orders">My Orders</a>
            <span>/</span>
            <span style="color: var(--ink-primary);">{{ $order->order_number }}</span>
        </nav>

        <div class="policy-hero-banner account-banner">
            <div>
                <span class="eyebrow">Order Details</span>
                <h1 class="section-heading">Order {{ $order->order_number }}</h1>
                <p>
                    Placed on {{ $order->created_at?->format('d M Y, h:i A') }} · Status: {{ ucfirst($order->status) }}
                </p>
            </div>
            <div class="account-header-actions">
                <a href="{{ route('customer.account') }}#orders" class="btn btn-outline-light btn-sm">Back to My Orders</a>
                <a href="{{ route('storefront.contact') }}" class="btn btn-light-solid btn-sm">Need Help?</a>
            </div>
        </div>

        @unless ($isCancelled)
            <section class="checkout-panel ecom-tracker-card" aria-label="Order progress">
                <div class="ecom-tracker-steps">
                    @foreach ([1 => 'Order Placed', 2 => 'Confirmed', 3 => 'Shipped', 4 => 'Delivered'] as $stepNum => $stepLabel)
                        <div class="ecom-tracker-step {{ $currentStep >= $stepNum ? 'is-done' : '' }}">
                            <span class="ecom-tracker-dot" aria-hidden="true">{{ $currentStep > $stepNum ? '✓' : $stepNum }}</span>
                            <strong>{{ $stepLabel }}</strong>
                        </div>
                    @endforeach
                </div>
            </section>
        @else
            <div class="account-error" role="status">
                This order is marked as <strong>{{ ucfirst($order->status) }}</strong>. Contact client care if you need assistance.
            </div>
        @endunless

        <div class="account-grid">
            <section class="checkout-panel">
                <div class="account-panel-head">
                    <span class="eyebrow">Items</span>
                    <h2>Items Ordered ({{ $order->items->count() }})</h2>
                </div>
                <div class="account-order-list">
                    @foreach ($order->items as $item)
                        <div class="account-order-row">
                            <div>
                                <strong>{{ $item->product_name }}</strong>
                                <div class="account-muted-meta">
                                    {{ $item->variant ?: 'Standard' }} · Qty {{ $item->quantity }}
                                </div>
                            </div>
                            <strong>₹{{ number_format((float) $item->line_total, 2) }}</strong>
                        </div>
                    @endforeach
                </div>

                <div class="summary-line" style="margin-top: 18px;">
                    <span>Subtotal</span>
                    <span>₹{{ number_format((float) $order->subtotal, 2) }}</span>
                </div>
                @if ((float) $order->discount_amount > 0)
                    <div class="summary-line">
                        <span>Promo discount</span>
                        <span>−₹{{ number_format((float) $order->discount_amount, 2) }}</span>
                    </div>
                @endif
                <div class="summary-line total" style="border-top: 1px solid var(--border-medium); padding-top: 12px;">
                    <span>Total Paid</span>
                    <span>₹{{ number_format((float) $order->total, 2) }}</span>
                </div>
            </section>

            <section class="checkout-panel">
                <div class="account-panel-head">
                    <span class="eyebrow">Delivery Info</span>
                    <h2>Shipping &amp; Payment</h2>
                </div>
                <p class="account-address-body">
                    <strong>{{ $order->first_name }} {{ $order->last_name }}</strong><br>
                    {{ $order->address }}<br>
                    {{ $order->city }} {{ $order->postal_code }}<br>
                    @if ($order->customer_phone)
                        {{ $order->customer_phone }}<br>
                    @endif
                    @if ($order->customer_email)
                        {{ $order->customer_email }}
                    @endif
                </p>
                <div class="contact-meta-list" style="margin-top: 16px;">
                    <div class="contact-meta-row">
                        <span>Delivery Method</span>
                        <p>{{ strtoupper((string) $order->delivery_method) }}</p>
                    </div>
                    @if ($order->store)
                        <div class="contact-meta-row">
                            <span>Boutique Store</span>
                            <p>{{ $order->store->name }}</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
