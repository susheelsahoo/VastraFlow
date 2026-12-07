@extends('layouts.admin')

@section('title', 'Inventory')
@section('page-title', 'Inventory')
@section('page-subtitle', 'Monitor store-specific stock, reservations, availability, and low-stock thresholds.')

@section('content')
    @include('admin.inventory.partials.navigation')

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="admin-card card h-100"><div class="card-body"><div class="small text-admin-muted">Inventory records</div><div class="h3 mb-0">{{ number_format((int) $summary->inventory_count) }}</div></div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="admin-card card h-100"><div class="card-body"><div class="small text-admin-muted">Available units</div><div class="h3 mb-0">{{ number_format((int) $summary->available_quantity) }}</div></div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="admin-card card h-100"><div class="card-body"><div class="small text-admin-muted">Low stock</div><div class="h3 mb-0 text-warning">{{ number_format((int) $summary->low_stock_count) }}</div></div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="admin-card card h-100"><div class="card-body"><div class="small text-admin-muted">Out of stock</div><div class="h3 mb-0 text-danger">{{ number_format((int) $summary->out_of_stock_count) }}</div></div></div>
        </div>
    </div>

    <div class="admin-card card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.inventory.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="search" class="form-label fw-semibold">Search</label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Product, slug, size, or colour">
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="store_id" class="form-label fw-semibold">Store</label>
                    <select id="store_id" name="store_id" class="form-select">
                        <option value="">All stores</option>
                        @foreach ($stores as $store)
                            <option value="{{ $store->id }}" @selected((string) request('store_id') === (string) $store->id)>{{ $store->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="stock_status" class="form-label fw-semibold">Stock status</label>
                    <select id="stock_status" name="stock_status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="healthy" @selected(request('stock_status') === 'healthy')>Healthy</option>
                        <option value="low" @selected(request('stock_status') === 'low')>Low stock</option>
                        <option value="out" @selected(request('stock_status') === 'out')>Out of stock</option>
                    </select>
                </div>
                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-admin-primary flex-grow-1">Filter</button>
                    <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Product / Variant</th>
                        <th scope="col">Store</th>
                        <th scope="col" class="text-end">On hand</th>
                        <th scope="col" class="text-end">Reserved</th>
                        <th scope="col" class="text-end">Available</th>
                        <th scope="col" class="text-end">Low at</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inventories as $inventory)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $inventory->variant->product->name }}</div>
                                <div class="small text-admin-muted">{{ $inventory->variant->size }} / {{ $inventory->variant->colour }}</div>
                            </td>
                            <td>{{ $inventory->store->name }}</td>
                            <td class="text-end">{{ number_format($inventory->quantity_on_hand) }}</td>
                            <td class="text-end">{{ number_format($inventory->quantity_reserved) }}</td>
                            <td class="text-end fw-semibold">{{ number_format($inventory->availableQuantity()) }}</td>
                            <td class="text-end">{{ number_format($inventory->reorder_level) }}</td>
                            <td>
                                @if ($inventory->isOutOfStock())
                                    <span class="badge text-bg-danger">Out of stock</span>
                                @elseif ($inventory->isLowStock())
                                    <span class="badge text-bg-warning">Low stock</span>
                                @else
                                    <span class="badge text-bg-success">Healthy</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                @can('adjust', $inventory)
                                    <a href="{{ route('admin.inventory.adjustments.create', $inventory) }}" class="btn btn-sm btn-outline-secondary">Manage</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-5 text-center text-admin-muted">No inventory records match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($inventories->hasPages())
            <div class="card-footer bg-white px-4 py-3">{{ $inventories->links() }}</div>
        @endif
    </div>
@endsection
