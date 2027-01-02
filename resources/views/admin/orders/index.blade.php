@extends('layouts.admin')

@section('title', 'Online Orders')
@section('page-title', 'Online orders')
@section('page-subtitle', 'Assign a fulfilment store to reserve stock, then fulfil or cancel each order.')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Order was not updated.</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $statusOptions = [
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'fulfilled' => 'Fulfilled',
            'cancelled' => 'Cancelled',
        ];
        $summaryCards = [
            ['label' => 'All orders', 'status' => '', 'count' => $orderSummary->sum(), 'tone' => 'all'],
            ['label' => 'Pending', 'status' => 'pending', 'count' => $orderSummary->get('pending', 0), 'tone' => 'pending'],
            ['label' => 'Processing', 'status' => 'processing', 'count' => $orderSummary->get('processing', 0), 'tone' => 'processing'],
            ['label' => 'Confirmed', 'status' => 'confirmed', 'count' => $orderSummary->get('confirmed', 0), 'tone' => 'processing'],
            ['label' => 'Shipped', 'status' => 'shipped', 'count' => $orderSummary->get('shipped', 0), 'tone' => 'fulfilled'],
            ['label' => 'Delivered', 'status' => 'delivered', 'count' => $orderSummary->get('delivered', 0), 'tone' => 'fulfilled'],
            ['label' => 'Cancelled', 'status' => 'cancelled', 'count' => $orderSummary->get('cancelled', 0), 'tone' => 'cancelled'],
        ];
    @endphp

    <section class="order-summary-grid mb-4" aria-label="Order status summary">
        @foreach ($summaryCards as $card)
            <a href="{{ route('admin.orders.index', array_filter(['status' => $card['status'], 'search' => $search])) }}" @class(['order-summary-card', 'is-active' => $selectedStatus === $card['status'], 'is-'.$card['tone']])>
                <span>{{ $card['label'] }}</span>
                <strong>{{ number_format((int) $card['count']) }}</strong>
            </a>
        @endforeach
    </section>

    <section class="admin-card card order-filter-card mb-4" aria-labelledby="orders-filter-heading">
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3">
                <div>
                    <span class="dashboard-section-kicker">Order management</span>
                    <h2 id="orders-filter-heading" class="h5 fw-bold mb-1">Find an order</h2>
                    <p class="small text-admin-muted mb-0">Search by order, customer, email, or product.</p>
                </div>
                <form method="GET" action="{{ route('admin.orders.index') }}" class="order-filter-form">
                    <div>
                        <label for="orderSearch" class="form-label fw-semibold">Search</label>
                        <input type="search" id="orderSearch" name="search" value="{{ $search }}" class="form-control" maxlength="100" placeholder="Order, customer, or product">
                    </div>
                    <div>
                        <label for="orderStatus" class="form-label fw-semibold">Status</label>
                        <select id="orderStatus" name="status" class="form-select">
                            <option value="">All statuses</option>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-admin-primary" type="submit">Apply filters</button>
                        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section class="admin-card card order-list-card" aria-labelledby="orders-list-heading">
        <header class="order-list-heading">
            <div>
                <span class="dashboard-section-kicker">Online fulfilment</span>
                <h2 id="orders-list-heading" class="h5 fw-bold mb-0">{{ $selectedStatus !== '' ? $statusOptions[$selectedStatus] : 'All' }} orders</h2>
            </div>
            <span class="category-result-count">{{ number_format($orders->total()) }} shown</span>
        </header>

        <div class="table-responsive order-table-wrap">
            <table class="table order-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Items</th>
                        <th scope="col">Total</th>
                        <th scope="col">Fulfilment store</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Next action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}" class="order-number">{{ $order->order_number }}</a>
                                <span class="order-subline">{{ $order->created_at->format('d M Y · H:i') }} · {{ strtoupper($order->delivery_method) }}</span>
                            </td>
                            <td>
                                <strong>{{ $order->first_name }} {{ $order->last_name }}</strong>
                                @if ($order->customer_phone)
                                    <span class="order-subline">{{ $order->customer_phone }}</span>
                                @endif
                                @if ($order->customer_email)
                                    <span class="order-subline">{{ $order->customer_email }}</span>
                                @endif
                                <span class="order-subline">{{ $order->city }} · {{ $order->postal_code }}</span>
                            </td>
                            <td>
                                <strong>{{ number_format($order->items->sum('quantity')) }} {{ str('item')->plural($order->items->sum('quantity')) }}</strong>
                                <span class="order-subline">{{ $order->items->take(2)->map(fn ($item) => $item->product_name.' × '.$item->quantity)->join(', ') }}@if ($order->items->count() > 2) · +{{ $order->items->count() - 2 }} more @endif</span>
                            </td>
                            <td><strong class="order-total">₹{{ number_format((float) $order->total, 2) }}</strong></td>
                            <td>
                                @if ($order->store)
                                    <span class="order-store-badge">{{ $order->store->name }}</span>
                                @else
                                    <span class="order-store-pending">Not assigned</span>
                                @endif
                            </td>
                            <td>
                                <span @class(['order-status-badge', 'is-pending' => $order->status === 'pending', 'is-processing' => in_array($order->status, ['confirmed', 'processing'], true), 'is-fulfilled' => in_array($order->status, ['shipped', 'delivered', 'fulfilled'], true), 'is-cancelled' => $order->status === 'cancelled'])>
                                    {{ $statusOptions[$order->status] ?? str($order->status)->title() }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary mb-2">View details</a>
                                @can('update', $order)
                                    @if (in_array($order->status, ['pending', 'confirmed', 'processing', 'shipped'], true))
                                        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="order-action-form">
                                            @csrf
                                            @method('PATCH')
                                            <label class="visually-hidden" for="nextStatus{{ $order->id }}">Next action for {{ $order->order_number }}</label>
                                            <select id="nextStatus{{ $order->id }}" name="status" class="form-select form-select-sm" required>
                                                <option value="">Choose action</option>
                                                @if ($order->status === 'pending')
                                                    <option value="confirmed">Confirm order</option>
                                                    <option value="cancelled">Cancel order</option>
                                                @elseif ($order->status === 'confirmed')
                                                    <option value="processing">Start processing</option>
                                                    <option value="cancelled">Cancel order</option>
                                                @elseif ($order->status === 'processing')
                                                    <option value="shipped">Mark shipped</option>
                                                    <option value="cancelled">Cancel order</option>
                                                @else
                                                    <option value="delivered">Mark delivered</option>
                                                @endif
                                            </select>
                                            @if ($order->status === 'confirmed')
                                                <label class="visually-hidden" for="store{{ $order->id }}">Fulfilment store for {{ $order->order_number }}</label>
                                                <select id="store{{ $order->id }}" name="store_id" class="form-select form-select-sm">
                                                    <option value="">Choose store</option>
                                                    @foreach ($stores as $store)
                                                        <option value="{{ $store->id }}" @selected((int) $order->store_id === $store->id)>{{ $store->name }}</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                            @if ($order->status === 'processing')
                                                <label class="visually-hidden" for="tracking{{ $order->id }}">Tracking number for {{ $order->order_number }}</label>
                                                <input id="tracking{{ $order->id }}" name="tracking_number" class="form-control form-control-sm" maxlength="120" placeholder="Tracking number (optional)">
                                            @endif
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Save</button>
                                        </form>
                                    @else
                                        <span class="order-terminal-note">No further actions</span>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="category-empty-state">
                                    <span class="category-empty-icon" aria-hidden="true">OR</span>
                                    <h3>No orders found</h3>
                                    <p>Try another search or status filter. New online orders will appear here.</p>
                                    @if ($search !== '' || $selectedStatus !== '')
                                        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Clear filters</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="card-footer bg-white px-3 px-lg-4 py-3">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
