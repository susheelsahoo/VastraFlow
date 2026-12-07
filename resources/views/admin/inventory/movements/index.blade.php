@extends('layouts.admin')

@section('title', 'Stock Movements')
@section('page-title', 'Stock Movements')
@section('page-subtitle', 'Review immutable stock history across both stores and product variants.')

@section('content')
    @include('admin.inventory.partials.navigation')

    <div class="admin-card card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.stock-movements.index') }}" class="row g-3 align-items-end">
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
                    <label for="movement_type" class="form-label fw-semibold">Movement type</label>
                    <select id="movement_type" name="movement_type" class="form-select">
                        <option value="">All movement types</option>
                        @foreach ($movementTypes as $movementType)
                            <option value="{{ $movementType->value }}" @selected(request('movement_type') === $movementType->value)>{{ $movementType->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-admin-primary flex-grow-1">Filter</button>
                    <a href="{{ route('admin.stock-movements.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Date</th>
                        <th scope="col">Product / Variant</th>
                        <th scope="col">Store</th>
                        <th scope="col">Type</th>
                        <th scope="col" class="text-end">Change</th>
                        <th scope="col" class="text-end">Balance</th>
                        <th scope="col">Reason / Actor</th>
                        <th scope="col" class="pe-4">Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="ps-4 text-nowrap">{{ $movement->occurred_at->format('d M Y H:i') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $movement->variant->product->name }}</div>
                                <div class="small text-admin-muted">{{ $movement->variant->size }} / {{ $movement->variant->colour }}</div>
                            </td>
                            <td>{{ $movement->store->name }}</td>
                            <td>{{ $movement->movement_type->label() }}</td>
                            <td @class(['text-end fw-bold', 'text-success' => $movement->quantity_change > 0, 'text-danger' => $movement->quantity_change < 0])>
                                {{ $movement->quantity_change > 0 ? '+' : '' }}{{ number_format($movement->quantity_change) }}
                            </td>
                            <td class="text-end">{{ number_format($movement->quantity_before) }} → {{ number_format($movement->quantity_after) }}</td>
                            <td>
                                <div>{{ str($movement->reason_code)->replace('_', ' ')->title() }}</div>
                                <div class="small text-admin-muted">{{ $movement->actor?->name ?? 'System' }}</div>
                            </td>
                            <td class="pe-4">{{ $movement->note ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-5 text-center text-admin-muted">No stock movements match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="card-footer bg-white px-4 py-3">{{ $movements->links() }}</div>
        @endif
    </div>
@endsection
