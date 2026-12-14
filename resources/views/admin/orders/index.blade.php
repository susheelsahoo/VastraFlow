@extends('layouts.admin')

@section('title', 'Online Orders')
@section('page-title', 'Online Orders')
@section('page-subtitle', 'Assign a store to reserve stock, then fulfil or cancel each order.')

@section('content')
    <div class="admin-card card mb-4"><div class="card-body">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-sm-8 col-md-5">
                <label for="status" class="form-label fw-semibold">Order status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All orders</option>
                    @foreach (['pending' => 'Pending', 'processing' => 'Processing', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-admin-primary" type="submit">Filter</button> <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Clear</a></div>
        </form>
    </div></div>

    <div class="admin-card card overflow-hidden"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th class="ps-4">Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th class="text-end pe-4">Update</th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="ps-4"><div class="fw-semibold">{{ $order->order_number }}</div><div class="small text-admin-muted">{{ $order->created_at->format('d M Y H:i') }} · {{ strtoupper($order->delivery_method) }}</div>@if ($order->store)<div class="small text-admin-muted">Store: {{ $order->store->name }}</div>@endif</td>
                        <td>{{ $order->first_name }} {{ $order->last_name }}<div class="small text-admin-muted">{{ $order->customer_email }}</div><div class="small text-admin-muted">{{ $order->address }}, {{ $order->city }} {{ $order->postal_code }}</div></td>
                        <td>@foreach ($order->items as $item)<div>{{ $item->product_name }} × {{ $item->quantity }}@if ($item->variant) <span class="text-admin-muted">({{ $item->variant }})</span>@endif</div>@endforeach</td>
                        <td>₹{{ number_format((float) $order->total, 2) }}</td>
                        <td><span @class(['badge', 'text-bg-success' => $order->status === 'fulfilled', 'text-bg-warning' => in_array($order->status, ['pending', 'processing'], true), 'text-bg-secondary' => $order->status === 'cancelled'])>{{ str($order->status)->title() }}</span></td>
                        <td class="text-end pe-4">
                            <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="d-inline-flex gap-2">@csrf @method('PATCH')
                                <select name="status" class="form-select form-select-sm" aria-label="Status for {{ $order->order_number }}">
                                    @foreach (['pending' => 'Pending', 'processing' => 'Processing', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled'] as $value => $label)
                                        <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @if ($order->status === 'pending')
                                    <select name="store_id" class="form-select form-select-sm" aria-label="Fulfilment store for {{ $order->order_number }}">
                                        <option value="">Choose store</option>
                                        @foreach ($stores as $store)
                                            <option value="{{ $store->id }}">{{ $store->name }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <button type="submit" class="btn btn-sm btn-outline-secondary">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-5 text-center text-admin-muted">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($orders->hasPages())<div class="card-footer bg-white px-4 py-3">{{ $orders->links() }}</div>@endif
    </div>
@endsection
