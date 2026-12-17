@extends('layouts.admin')

@section('title', 'Stock Movements')
@section('page-title', 'Stock Movements')
@section('page-subtitle', 'Trace every stock increase and reduction recorded for your two stores.')

@section('page-actions')
    <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary">Current stock</a>
@endsection

@section('content')
    @include('admin.inventory.partials.navigation')

    <section class="movement-intro mb-4">
        <div class="movement-intro-icon" aria-hidden="true">↕</div>
        <div>
            <span class="dashboard-section-kicker">Inventory ledger</span>
            <h2 class="h5 fw-bold mb-1">A complete, read-only stock history</h2>
            <p class="mb-0">Each entry records the quantity change, resulting balance, store, reason, and staff member. Posted history cannot be edited or deleted.</p>
        </div>
        <div class="movement-ledger-count"><strong>{{ number_format($movements->total()) }}</strong><span>records</span></div>
    </section>

    <section class="admin-card card movement-filter-card mb-4" aria-labelledby="movement-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2 mb-3">
                <div>
                    <span class="dashboard-section-kicker">History search</span>
                    <h2 id="movement-filter-heading" class="h5 fw-bold mb-1">Find a stock movement</h2>
                    <p class="small text-admin-muted mb-0">Search products and identifiers, then narrow by store and movement type.</p>
                </div>
                @if (request()->hasAny(['search', 'store_id', 'movement_type']))
                    <a href="{{ route('admin.stock-movements.index') }}" class="inventory-clear-link">Clear all filters</a>
                @endif
            </div>

            <form method="GET" action="{{ route('admin.stock-movements.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-xl-5">
                    <label for="search" class="form-label fw-semibold">Product or identifier</label>
                    <div class="inventory-search-field">
                        <span aria-hidden="true"></span>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" maxlength="100" placeholder="Product, SKU, barcode, size, or colour">
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <label for="store_id" class="form-label fw-semibold">Store location</label>
                    <select id="store_id" name="store_id" class="form-select">
                        <option value="">All stores</option>
                        @foreach ($stores as $store)
                            <option value="{{ $store->id }}" @selected((string) request('store_id') === (string) $store->id)>{{ $store->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="movement_type" class="form-label fw-semibold">Movement type</label>
                    <select id="movement_type" name="movement_type" class="form-select">
                        <option value="">All types</option>
                        @foreach ($movementTypes as $movementType)
                            <option value="{{ $movementType->value }}" @selected(request('movement_type') === $movementType->value)>{{ $movementType->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-xl-2">
                    <button type="submit" class="btn btn-admin-primary w-100">Apply filters</button>
                </div>
            </form>
        </div>
    </section>

    <section class="admin-card card movement-history-card overflow-hidden" aria-labelledby="movement-history-heading">
        <header class="inventory-list-header">
            <div>
                <span class="dashboard-section-kicker">Newest first</span>
                <h2 id="movement-history-heading" class="h5 fw-bold mb-0">Movement history</h2>
            </div>
            <div class="inventory-result-count"><strong>{{ number_format($movements->total()) }}</strong> {{ str('record')->plural($movements->total()) }}</div>
        </header>

        <div class="table-responsive movement-table-wrap">
            <table class="table movement-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Date & time</th>
                        <th scope="col">Product & variant</th>
                        <th scope="col">Store</th>
                        <th scope="col">Movement</th>
                        <th scope="col" class="text-center">Change</th>
                        <th scope="col">Balance</th>
                        <th scope="col">Reason & staff</th>
                        <th scope="col">Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="movement-date-cell">
                                <strong>{{ $movement->occurred_at->format('d M Y') }}</strong>
                                <span>{{ $movement->occurred_at->format('h:i A') }}</span>
                            </td>
                            <td>
                                <div class="movement-product-cell">
                                    <span class="inventory-product-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($movement->variant->product->name, 0, 1)) }}</span>
                                    <div class="inventory-product-copy">
                                        <strong>{{ $movement->variant->product->name }}</strong>
                                        @if ($movement->variant->product->trashed())
                                            <span class="inventory-cell-caption">Deleted product</span>
                                        @endif
                                        <span class="inventory-variant-line">
                                            <span>{{ $movement->variant->colour }}</span>
                                            <span>{{ $movement->variant->size }}</span>
                                            <code>{{ $movement->variant->sku }}</code>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="inventory-store-name">{{ $movement->store->name }}</span>
                                <span class="inventory-store-code">{{ str($movement->store->code)->replace('-', ' ')->title() }}</span>
                            </td>
                            <td>
                                @php($movementClass = match ($movement->movement_type) {
                                    App\Enums\StockMovementType::OpeningStock => 'is-opening',
                                    App\Enums\StockMovementType::Damage => 'is-damage',
                                    default => 'is-adjustment',
                                })
                                <span class="movement-type-badge {{ $movementClass }}">{{ $movement->movement_type->label() }}</span>
                            </td>
                            <td class="text-center">
                                <span @class([
                                    'movement-quantity-change',
                                    'is-increase' => $movement->quantity_change > 0,
                                    'is-decrease' => $movement->quantity_change < 0,
                                    'is-neutral' => $movement->quantity_change === 0,
                                ])>{{ $movement->quantity_change > 0 ? '+' : '' }}{{ number_format($movement->quantity_change) }}</span>
                            </td>
                            <td>
                                <div class="movement-balance"><strong>{{ number_format($movement->quantity_after) }}</strong><span>after</span></div>
                                <div class="movement-balance-before">from {{ number_format($movement->quantity_before) }}</div>
                            </td>
                            <td>
                                <strong class="movement-reason">{{ str($movement->reason_code)->replace('_', ' ')->title() }}</strong>
                                <span class="movement-actor">{{ $movement->actor?->name ?? 'System' }}</span>
                            </td>
                            <td><span class="movement-note" title="{{ $movement->note ?: 'No note' }}">{{ $movement->note ?: 'No note' }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="inventory-empty-state">
                                    <span aria-hidden="true">↕</span>
                                    <strong>No movements found</strong>
                                    <p>Try changing the search, store, or movement type filters.</p>
                                    <a href="{{ route('admin.stock-movements.index') }}" class="btn btn-sm btn-outline-secondary">Reset filters</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements->hasPages())
            <footer class="admin-pagination">
                {{ $movements->onEachSide(1)->links() }}
            </footer>
        @endif
    </section>
@endsection
