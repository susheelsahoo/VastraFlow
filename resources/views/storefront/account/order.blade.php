@extends('layouts.storefront')

@section('title', 'Order ' . $order->order_number . ' — Gurniwaz Boutique')
@section('main-class', 'container')

@section('content')
    <div class="account-page">
        <div class="policy-hero-banner account-banner">
            <div>
                <span class="eyebrow">Order Details</span>
                <h1 class="section-heading">Order {{ $order->order_number }}</h1>
                <p>
                    Placed on {{ $order->created_at?->format('d M Y, h:i A') }} · Status: {{ ucfirst($order->status) }}
                </p>
            </div>
            <a href="{{ route('customer.account') }}" class="btn btn-outline-light btn-sm">Back to My Account</a>
        </div>

        <div class="account-grid">
            <section class="checkout-panel">
                <div class="account-panel-head">
                    <span class="eyebrow">Order Summary</span>
                    <h2>Items Ordered</h2>
                </div>
                <div class="account-order-list">
                    @foreach ($order->items as $item)
                        <div class="account-order-row">
                            <div>
                                <strong>{{ $item->product_name }}</strong>
                                <div class="account-muted-meta">
                                    {{ $item->variant ?? 'Standard' }} • Qty {{ $item->quantity }}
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
                <div class="summary-line total" style="border-top: 1px solid var(--border-medium); padding-top: 12px;">
                    <span>Total</span>
                    <span>₹{{ number_format((float) $order->total, 2) }}</span>
                </div>
            </section>

            <section class="checkout-panel">
                <h2>Delivery &amp; Payment</h2>
                <p class="account-address-body">
                    <strong>{{ $order->first_name }} {{ $order->last_name }}</strong><br>
                    {{ $order->address }}<br>
                    {{ $order->city }} {{ $order->postal_code }}<br>
                    {{ $order->customer_email }}
                </p>
                <p class="account-muted-meta" style="margin-top: 14px;">
                    Method: {{ strtoupper((string) $order->delivery_method) }}
                </p>
            </section>
        </div>
    </div>
@endsection
