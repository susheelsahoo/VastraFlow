@extends('layouts.admin')

@section('title', 'Order '.$order->order_number)
@section('page-eyebrow', 'Order overview')
@section('page-title', $order->order_number)
@section('page-subtitle', 'Placed '.$order->created_at->format('d M Y · H:i').' · '.str($order->delivery_method)->title())

@section('page-actions')
    <div class="order-detail-actions">
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Back to orders</a>
        @can('update', $order)
            <form method="POST" action="{{ route('admin.orders.notify-status', $order) }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary">Resend WhatsApp status</button>
            </form>
        @endcan
        <span @class(['order-status-badge', 'is-pending' => $order->status === 'pending', 'is-processing' => in_array($order->status, ['confirmed', 'processing'], true), 'is-fulfilled' => in_array($order->status, ['shipped', 'delivered', 'fulfilled'], true), 'is-cancelled' => $order->status === 'cancelled'])>
            {{ str($order->status)->title() }}
        </span>
    </div>
@endsection

@section('content')
    <section class="order-detail-summary mb-4" aria-label="Order summary">
        <article class="order-detail-stat">
            <span>Order total</span>
            <strong>₹{{ number_format((float) $order->total, 2) }}</strong>
        </article>
        <article class="order-detail-stat">
            <span>Items</span>
            <strong>{{ number_format((int) $order->items->sum('quantity')) }}</strong>
        </article>
        <article class="order-detail-stat">
            <span>Fulfilment store</span>
            <strong>{{ $order->store?->name ?? 'Not assigned' }}</strong>
        </article>
        <article class="order-detail-stat">
            <span>Payment records</span>
            <strong>{{ number_format($order->payments->count()) }}</strong>
        </article>
    </section>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <section class="admin-card card order-detail-card mb-4" aria-labelledby="order-items-heading">
                <header class="order-detail-card-heading">
                    <div>
                        <span class="dashboard-section-kicker">Purchase</span>
                        <h2 id="order-items-heading">Order items</h2>
                    </div>
                    <span class="category-result-count">{{ number_format((int) $order->items->sum('quantity')) }} {{ str('item')->plural((int) $order->items->sum('quantity')) }}</span>
                </header>
                <div class="table-responsive">
                    <table class="table order-detail-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Product</th>
                                <th scope="col" class="text-end">Unit price</th>
                                <th scope="col" class="text-end">Qty</th>
                                <th scope="col" class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($order->items as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->product_name }}</strong>
                                        @if ($item->variant)
                                            <span class="order-subline">{{ $item->variant }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td class="text-end">{{ number_format($item->quantity) }}</td>
                                    <td class="text-end fw-semibold">₹{{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-admin-muted py-4">This order has no item records.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr><th colspan="3" class="text-end">Subtotal</th><td class="text-end">₹{{ number_format((float) $order->subtotal, 2) }}</td></tr>
                            @if ((float) $order->discount_amount > 0)
                                <tr><th colspan="3" class="text-end">Promo discount</th><td class="text-end text-success">−₹{{ number_format((float) $order->discount_amount, 2) }}</td></tr>
                            @endif
                            <tr><th colspan="3" class="text-end">Order total</th><td class="text-end">₹{{ number_format((float) $order->total, 2) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section class="admin-card card order-detail-card" aria-labelledby="order-delivery-heading">
                <header class="order-detail-card-heading">
                    <div>
                        <span class="dashboard-section-kicker">Delivery</span>
                        <h2 id="order-delivery-heading">Fulfilment details</h2>
                    </div>
                </header>
                <div class="card-body p-3 p-lg-4">
                    <dl class="order-detail-list mb-0">
                        <div><dt>Delivery method</dt><dd>{{ str($order->delivery_method)->title() }}</dd></div>
                        <div><dt>Fulfilment store</dt><dd>{{ $order->store?->name ?? 'Not assigned' }}</dd></div>
                        <div><dt>Shipping address</dt><dd>{{ $order->address }}, {{ $order->city }}, {{ $order->postal_code }}</dd></div>
                        @if ($order->shipment)
                            <div><dt>Shipment status</dt><dd>{{ str($order->shipment->status->value)->title() }}</dd></div>
                            @if ($order->shipment->tracking_number)
                                <div><dt>Tracking number</dt><dd>{{ $order->shipment->tracking_number }}</dd></div>
                            @endif
                        @endif
                    </dl>
                    @if ($order->reservations->isNotEmpty())
                        <div class="order-detail-reservations">
                            <h3>Stock reservations</h3>
                            @foreach ($order->reservations as $reservation)
                                <div class="order-detail-reservation-row">
                                    <span>{{ $reservation->inventory->store->name }}</span>
                                    <span>{{ number_format($reservation->quantity) }} units · {{ str($reservation->status->value)->title() }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <aside class="col-12 col-xl-4">
            <section class="admin-card card order-detail-card mb-4" aria-labelledby="order-customer-heading">
                <header class="order-detail-card-heading">
                    <div>
                        <span class="dashboard-section-kicker">Customer</span>
                        <h2 id="order-customer-heading">{{ $order->first_name }} {{ $order->last_name }}</h2>
                    </div>
                    <span class="order-detail-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($order->first_name, 0, 1).mb_substr($order->last_name, 0, 1)) }}</span>
                </header>
                <div class="card-body p-3 p-lg-4">
                    @php($customerPhone = $order->customer_phone ?: $order->customer?->phone)
                    <dl class="order-detail-list mb-0">
                        <div>
                            <dt>WhatsApp / Phone</dt>
                            <dd>
                                @if (filled($customerPhone))
                                    <a href="tel:{{ preg_replace('/[^+\d]/', '', (string) $customerPhone) }}">{{ $customerPhone }}</a>
                                @else
                                    <span class="text-admin-muted">Not provided</span>
                                @endif
                            </dd>
                        </div>
                        @if ($order->customer_email)
                            <div><dt>Email address</dt><dd><a href="mailto:{{ $order->customer_email }}">{{ $order->customer_email }}</a></dd></div>
                        @endif
                        <div><dt>Order date</dt><dd>{{ $order->created_at->format('d M Y') }}</dd></div>
                    </dl>
                </div>
            </section>

            <section class="admin-card card order-detail-card" aria-labelledby="order-payment-heading">
                <header class="order-detail-card-heading">
                    <div>
                        <span class="dashboard-section-kicker">Transactions</span>
                        <h2 id="order-payment-heading">Payment information</h2>
                    </div>
                </header>
                <div class="card-body p-3 p-lg-4">
                    @forelse ($order->payments as $payment)
                        <article @class(['order-detail-payment', 'is-last' => $loop->last])>
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <strong>{{ str($payment->payment_method)->title() }}</strong>
                                <span class="badge text-bg-light">{{ str($payment->status->value)->title() }}</span>
                            </div>
                            <p class="order-detail-payment-amount">₹{{ number_format((float) $payment->amount, 2) }}</p>
                            @if ($payment->provider_reference)
                                <p class="small text-admin-muted mb-0">Ref: {{ $payment->provider_reference }}</p>
                            @endif
                        </article>
                    @empty
                        <div class="order-detail-empty">
                            <span aria-hidden="true">₹</span>
                            <p>No payment record has been added.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>
@endsection
