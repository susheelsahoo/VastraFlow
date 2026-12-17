@extends('layouts.admin')

@section('title', 'Inventory')
@section('page-title', 'Inventory')
@section('page-subtitle', 'Monitor quantities, reservations, and reorder risks across both stores.')

@section('page-actions')
    <a href="{{ route('admin.stock-movements.index') }}" class="btn btn-outline-secondary">Movement history</a>
@endsection

@section('content')
    @include('admin.inventory.partials.navigation')

    <section class="row g-3 mb-4" aria-label="Inventory summary">
        <div class="col-6 col-xl-3">
            <article class="dashboard-stat-card inventory-stat-card h-100">
                <div class="dashboard-stat-icon" aria-hidden="true">IV</div>
                <div>
                    <span class="dashboard-stat-label">Stock records</span>
                    <strong class="dashboard-stat-value">{{ number_format((int) $summary->inventory_count) }}</strong>
                    <span class="dashboard-stat-detail">Across active variants</span>
                </div>
            </article>
        </div>
        <div class="col-6 col-xl-3">
            <article class="dashboard-stat-card inventory-stat-card h-100">
                <div class="dashboard-stat-icon dashboard-stat-icon-success" aria-hidden="true">AV</div>
                <div>
                    <span class="dashboard-stat-label">Available units</span>
                    <strong class="dashboard-stat-value">{{ number_format((int) $summary->available_quantity) }}</strong>
                    <span class="dashboard-stat-detail">Ready for sale</span>
                </div>
            </article>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.inventory.index', ['stock_status' => 'low']) }}" class="dashboard-stat-card inventory-stat-card inventory-stat-link h-100">
                <div class="dashboard-stat-icon dashboard-stat-icon-warning" aria-hidden="true">LS</div>
                <div>
                    <span class="dashboard-stat-label">Low stock</span>
                    <strong class="dashboard-stat-value">{{ number_format((int) $summary->low_stock_count) }}</strong>
                    <span class="dashboard-stat-detail">Review reorder levels</span>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.inventory.index', ['stock_status' => 'out']) }}" class="dashboard-stat-card inventory-stat-card inventory-stat-link h-100">
                <div class="dashboard-stat-icon inventory-stat-icon-danger" aria-hidden="true">OS</div>
                <div>
                    <span class="dashboard-stat-label">Out of stock</span>
                    <strong class="dashboard-stat-value">{{ number_format((int) $summary->out_of_stock_count) }}</strong>
                    <span class="dashboard-stat-detail">Needs attention</span>
                </div>
            </a>
        </div>
    </section>

    <section class="admin-card card inventory-filter-card mb-4" aria-labelledby="inventory-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2 mb-3">
                <div>
                    <span class="dashboard-section-kicker">Stock finder</span>
                    <h2 id="inventory-filter-heading" class="h5 fw-bold mb-1">Find inventory</h2>
                    <p class="small text-admin-muted mb-0">Search identifiers and narrow results by location or stock health.</p>
                </div>
                @if (request()->hasAny(['search', 'store_id', 'stock_status']))
                    <a href="{{ route('admin.inventory.index') }}" class="inventory-clear-link">Clear all filters</a>
                @endif
            </div>

            <form method="GET" action="{{ route('admin.inventory.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-xl-5">
                    <label for="search" class="form-label fw-semibold">Product or identifier</label>
                    <div class="inventory-search-field">
                        <span aria-hidden="true"></span>
                        <input
                            type="search"
                            id="search"
                            name="search"
                            value="{{ request('search') }}"
                            class="form-control"
                            maxlength="100"
                            placeholder="Product, SKU, barcode, size, or colour"
                        >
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
                    <label for="stock_status" class="form-label fw-semibold">Stock health</label>
                    <select id="stock_status" name="stock_status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="healthy" @selected(request('stock_status') === 'healthy')>Healthy</option>
                        <option value="low" @selected(request('stock_status') === 'low')>Low stock</option>
                        <option value="out" @selected(request('stock_status') === 'out')>Out of stock</option>
                    </select>
                </div>
                <div class="col-12 col-xl-2">
                    <button type="submit" class="btn btn-admin-primary w-100">Apply filters</button>
                </div>
            </form>
        </div>
    </section>

    <section class="admin-card card inventory-list-card overflow-hidden" aria-labelledby="inventory-list-heading">
        <div class="inventory-list-header">
            <div>
                <span class="dashboard-section-kicker">Current stock</span>
                <h2 id="inventory-list-heading" class="h5 fw-bold mb-0">Inventory records</h2>
            </div>
            <div class="inventory-result-count">
                <strong>{{ number_format($inventories->total()) }}</strong>
                {{ str('result')->plural($inventories->total()) }}
            </div>
        </div>

        <div class="table-responsive inventory-table-wrap">
            <table class="table inventory-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Product & variant</th>
                        <th scope="col">Location</th>
                        <th scope="col">Stock position</th>
                        <th scope="col" class="text-center">Available</th>
                        <th scope="col">Reorder level</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inventories as $inventory)
                        <tr @class(['inventory-row-alert' => $inventory->isLowStock(), 'inventory-row-danger' => $inventory->isOutOfStock()])>
                            <td>
                                <div class="inventory-product-cell">
                                    <span class="inventory-product-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($inventory->variant->product->name, 0, 1)) }}</span>
                                    <div class="inventory-product-copy">
                                        <strong>{{ $inventory->variant->product->name }}</strong>
                                        <span class="inventory-variant-line">
                                            <span>{{ $inventory->variant->colour }}</span>
                                            <span>{{ $inventory->variant->size }}</span>
                                            <code>{{ $inventory->variant->sku }}</code>
                                        </span>
                                        <small>Barcode: {{ $inventory->variant->barcode }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="inventory-store-name">{{ $inventory->store->name }}</span>
                                <span class="inventory-store-code">{{ str($inventory->store->code)->replace('-', ' ')->title() }}</span>
                            </td>
                            <td>
                                <div class="inventory-balance-grid">
                                    <span><small>On hand</small><strong>{{ number_format($inventory->quantity_on_hand) }}</strong></span>
                                    <span><small>Reserved</small><strong>{{ number_format($inventory->quantity_reserved) }}</strong></span>
                                </div>
                            </td>
                            <td class="text-center">
                                <span @class([
                                    'inventory-available-quantity',
                                    'is-low' => $inventory->isLowStock(),
                                    'is-out' => $inventory->isOutOfStock(),
                                ])>{{ number_format($inventory->availableQuantity()) }}</span>
                            </td>
                            <td>
                                <strong>{{ number_format($inventory->reorder_level) }}</strong>
                                <span class="inventory-cell-caption">units</span>
                            </td>
                            <td>
                                @if ($inventory->isOutOfStock())
                                    <span class="inventory-status is-out"><i></i>Out of stock</span>
                                @elseif ($inventory->isLowStock())
                                    <span class="inventory-status is-low"><i></i>Low stock</span>
                                @else
                                    <span class="inventory-status is-healthy"><i></i>Healthy</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @can('adjust', $inventory)
                                    <a href="{{ route('admin.inventory.adjustments.create', $inventory) }}" class="btn btn-sm inventory-manage-button">Manage stock</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="inventory-empty-state">
                                    <span aria-hidden="true">0</span>
                                    <strong>No inventory found</strong>
                                    <p>Try changing the search, store, or stock-health filters.</p>
                                    <a href="{{ route('admin.inventory.index') }}" class="btn btn-sm btn-outline-secondary">Reset filters</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($inventories->hasPages())
            <footer class="admin-pagination">
                {{ $inventories->onEachSide(1)->links() }}
            </footer>
        @endif
    </section>
@endsection
