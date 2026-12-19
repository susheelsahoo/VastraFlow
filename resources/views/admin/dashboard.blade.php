@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('page-subtitle')
    Live overview of catalogue, inventory, customers, and store operations.
@endsection

@section('page-actions')
    <a href="{{ route('storefront.home') }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener">View storefront</a>
@endsection

@section('content')
    <section class="dashboard-hero mb-4" aria-labelledby="dashboard-welcome-heading">
        <div>
            <span class="dashboard-eyebrow">{{ now()->format('l, d F Y') }}</span>
            <h2 id="dashboard-welcome-heading" class="dashboard-hero-title">Welcome back, {{ auth()->user()->name }}</h2>
            <p class="dashboard-hero-copy mb-0">Monitor the two stores, spot stock risks, and continue daily work from one place.</p>
        </div>
        <div class="dashboard-hero-actions">
            @can('create', App\Models\Product::class)
                <a href="{{ route('admin.products.create') }}" class="btn btn-light">Add product</a>
            @endcan
            @if (auth()->user()->hasPermission(App\Enums\UserPermission::UsePointOfSale))
                <a href="{{ route('pos.register') }}" class="btn dashboard-btn-ghost">Open POS</a>
            @endif
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="Business summary">
        @if ($canViewCatalogue)
            <div class="col-6 col-xl-3">
                <article class="dashboard-stat-card h-100">
                    <div class="dashboard-stat-icon" aria-hidden="true">PR</div>
                    <div>
                        <span class="dashboard-stat-label">Products</span>
                        <strong class="dashboard-stat-value">{{ number_format($catalogueSummary['products']) }}</strong>
                        <span class="dashboard-stat-detail">{{ number_format($catalogueSummary['published']) }} published</span>
                    </div>
                </article>
            </div>
        @endif

        @if ($canViewInventory)
            <div class="col-6 col-xl-3">
                <article class="dashboard-stat-card h-100">
                    <div class="dashboard-stat-icon dashboard-stat-icon-success" aria-hidden="true">ST</div>
                    <div>
                        <span class="dashboard-stat-label">Available stock</span>
                        <strong class="dashboard-stat-value">{{ number_format((int) $inventorySummary->available) }}</strong>
                        <span class="dashboard-stat-detail">{{ number_format((int) $inventorySummary->reserved) }} reserved</span>
                    </div>
                </article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="dashboard-stat-card h-100">
                    <div class="dashboard-stat-icon dashboard-stat-icon-warning" aria-hidden="true">AL</div>
                    <div>
                        <span class="dashboard-stat-label">Stock alerts</span>
                        <strong class="dashboard-stat-value">{{ number_format((int) $inventorySummary->low_stock + (int) $inventorySummary->out_of_stock) }}</strong>
                        <span class="dashboard-stat-detail">{{ number_format((int) $inventorySummary->out_of_stock) }} out of stock</span>
                    </div>
                </article>
            </div>
        @endif

        @if ($canViewCustomers)
            <div class="col-6 col-xl-3">
                <article class="dashboard-stat-card h-100">
                    <div class="dashboard-stat-icon dashboard-stat-icon-info" aria-hidden="true">CU</div>
                    <div>
                        <span class="dashboard-stat-label">Customers</span>
                        <strong class="dashboard-stat-value">{{ number_format($customerCount) }}</strong>
                        <a href="{{ route('admin.customers.index') }}" class="dashboard-stat-link">View customers</a>
                    </div>
                </article>
            </div>
        @elseif ($canManageStaff)
            <div class="col-6 col-xl-3">
                <article class="dashboard-stat-card h-100">
                    <div class="dashboard-stat-icon dashboard-stat-icon-info" aria-hidden="true">SF</div>
                    <div>
                        <span class="dashboard-stat-label">Active staff</span>
                        <strong class="dashboard-stat-value">{{ number_format($staffCount) }}</strong>
                        <a href="{{ route('admin.users.index') }}" class="dashboard-stat-link">Staff Access</a>
                    </div>
                </article>
            </div>
        @endif
    </section>

    @if ($canViewInventory)
        <section class="row g-4 mb-4">
            <div class="col-12 col-xxl-8">
                <article class="admin-card card h-100" data-dashboard-inventory>
                    <div class="card-header dashboard-card-header">
                        <div>
                            <span class="dashboard-section-kicker">Inventory watch</span>
                            <h2 class="h5 fw-bold mb-1">Stock requiring attention</h2>
                            <p class="text-admin-muted small mb-0">Switch between low-stock items and the latest recorded movements.</p>
                        </div>
                        <a href="{{ route('admin.inventory.index') }}" class="btn btn-sm btn-outline-secondary">Full inventory</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="dashboard-toolbar">
                            <div class="dashboard-tabs" role="tablist" aria-label="Inventory view">
                                <button type="button" class="dashboard-tab active" role="tab" aria-selected="true" data-dashboard-tab="alerts">Stock alerts</button>
                                <button type="button" class="dashboard-tab" role="tab" aria-selected="false" data-dashboard-tab="movements">Movements</button>
                            </div>
                            <div class="dashboard-store-filter" aria-label="Filter by store">
                                <button type="button" class="active" aria-pressed="true" data-dashboard-store-filter="all">All stores</button>
                                @foreach ($storeSummaries as $store)
                                    <button type="button" aria-pressed="false" data-dashboard-store-filter="{{ $store->code }}">{{ $store->name }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div role="tabpanel" data-dashboard-panel="alerts">
                            <div class="table-responsive">
                                <table class="table dashboard-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Product / variant</th>
                                            <th scope="col">Store</th>
                                            <th scope="col" class="text-end">Available</th>
                                            <th scope="col" class="text-end">Reorder at</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($lowStockItems as $inventory)
                                            <tr data-dashboard-store-row="{{ $inventory->store->code }}">
                                                <td>
                                                    <strong class="d-block">{{ $inventory->variant->product->name }}</strong>
                                                    <span class="small text-admin-muted">{{ $inventory->variant->sku }} · {{ $inventory->variant->colour }} / {{ $inventory->variant->size }}</span>
                                                </td>
                                                <td><span class="dashboard-store-badge">{{ $inventory->store->name }}</span></td>
                                                <td class="text-end"><strong class="{{ $inventory->isOutOfStock() ? 'text-danger' : 'text-warning-emphasis' }}">{{ $inventory->availableQuantity() }}</strong></td>
                                                <td class="text-end text-admin-muted">{{ $inventory->reorder_level }}</td>
                                            </tr>
                                        @empty
                                            <tr data-dashboard-static-empty>
                                                <td colspan="4" class="dashboard-empty-state">No low-stock items. Inventory is above its reorder levels.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <p class="dashboard-empty-state mb-0" hidden data-dashboard-filter-empty>No items match this store filter.</p>
                        </div>

                        <div role="tabpanel" data-dashboard-panel="movements" hidden>
                            <div class="table-responsive">
                                <table class="table dashboard-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Movement</th>
                                            <th scope="col">Store</th>
                                            <th scope="col" class="text-end">Change</th>
                                            <th scope="col" class="text-end">When</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($recentMovements as $movement)
                                            <tr data-dashboard-store-row="{{ $movement->store->code }}">
                                                <td>
                                                    <strong class="d-block">{{ $movement->variant->product->name }}</strong>
                                                    <span class="small text-admin-muted">{{ $movement->movement_type->label() }} · {{ $movement->actor?->name ?? 'System' }}</span>
                                                </td>
                                                <td><span class="dashboard-store-badge">{{ $movement->store->name }}</span></td>
                                                <td class="text-end"><strong class="{{ $movement->quantity_change >= 0 ? 'text-success' : 'text-danger' }}">{{ $movement->quantity_change >= 0 ? '+' : '' }}{{ $movement->quantity_change }}</strong></td>
                                                <td class="text-end text-admin-muted small">{{ $movement->occurred_at->diffForHumans() }}</td>
                                            </tr>
                                        @empty
                                            <tr data-dashboard-static-empty>
                                                <td colspan="4" class="dashboard-empty-state">No stock movements have been recorded yet.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <p class="dashboard-empty-state mb-0" hidden data-dashboard-filter-empty>No movements match this store filter.</p>
                        </div>
                    </div>
                </article>
            </div>

            <div class="col-12 col-xxl-4">
                <article class="admin-card card h-100">
                    <div class="card-body p-4">
                        <span class="dashboard-section-kicker">Two-store position</span>
                        <h2 class="h5 fw-bold mb-1">Inventory by store</h2>
                        <p class="text-admin-muted small mb-4">Available quantities exclude reserved stock.</p>
                        <div class="d-grid gap-3">
                            @forelse ($storeSummaries as $store)
                                @php
                                    $availablePercent = (int) $store->on_hand > 0
                                        ? min(100, round(((int) $store->available / (int) $store->on_hand) * 100))
                                        : 0;
                                @endphp
                                <div class="dashboard-store-summary">
                                    <div class="d-flex justify-content-between gap-3 mb-2">
                                        <div><strong class="d-block">{{ $store->name }}</strong><span class="small text-admin-muted">{{ number_format((int) $store->reserved) }} reserved</span></div>
                                        <div class="text-end"><strong class="d-block">{{ number_format((int) $store->available) }}</strong><span class="small text-admin-muted">available</span></div>
                                    </div>
                                    <div class="dashboard-progress" role="progressbar" aria-label="{{ $store->name }} available stock" aria-valuenow="{{ $availablePercent }}" aria-valuemin="0" aria-valuemax="100">
                                        <span style="width: {{ $availablePercent }}%"></span>
                                    </div>
                                </div>
                            @empty
                                <p class="dashboard-empty-state mb-0">The protected stores have not been configured.</p>
                            @endforelse
                        </div>
                    </div>
                </article>
            </div>
        </section>
    @endif

    <section class="row g-4 mb-4">
        @if ($canViewCatalogue)
            <div class="col-12 col-xl-7">
                <article class="admin-card card h-100">
                    <div class="card-header dashboard-card-header">
                        <div><span class="dashboard-section-kicker">Catalogue</span><h2 class="h5 fw-bold mb-0">Recently added products</h2></div>
                        <a href="{{ route('admin.catalogue.index') }}" class="btn btn-sm btn-outline-secondary">Manage catalogue</a>
                    </div>
                    <div class="card-body p-0">
                        @forelse ($recentProducts as $product)
                            <div class="dashboard-product-row">
                                <div class="dashboard-product-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</div>
                                <div class="dashboard-product-copy"><strong>{{ $product->name }}</strong><span>{{ $product->category?->name ?? 'Uncategorised' }} · {{ $product->variants_count }} variants</span></div>
                                <span class="badge {{ $product->status === App\Enums\ProductStatus::Published ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $product->status->label() }}</span>
                                <span class="dashboard-product-price">₹{{ number_format((float) $product->price, 2) }}</span>
                            </div>
                        @empty
                            <p class="dashboard-empty-state mb-0">No products have been added yet.</p>
                        @endforelse
                    </div>
                </article>
            </div>
        @endif

        <div class="col-12 {{ $canViewCatalogue ? 'col-xl-5' : '' }}">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <span class="dashboard-section-kicker">Quick actions</span>
                    <h2 class="h5 fw-bold mb-3">Continue your work</h2>
                    <div class="dashboard-quick-actions">
                        @can('create', App\Models\Product::class)
                            <a href="{{ route('admin.products.create') }}"><span>+</span><strong>Add product</strong><small>Create variants and opening stock</small></a>
                        @endcan
                        @if ($canViewInventory)
                            <a href="{{ route('admin.inventory.index', ['stock' => 'low']) }}"><span>!</span><strong>Review stock alerts</strong><small>Check low and out-of-stock variants</small></a>
                        @endif
                        @can('create', App\Models\Customer::class)
                            <a href="{{ route('admin.customers.create') }}"><span>+</span><strong>Add customer</strong><small>Record profile and addresses</small></a>
                        @endcan
                        @if ($canManageStaff)
                            <a href="{{ route('admin.users.index') }}"><span>SF</span><strong>Staff Access</strong><small>{{ number_format($staffCount) }} active staff accounts</small></a>
                        @endif
                        @can('viewAny', App\Models\WebsiteSetting::class)
                            <a href="{{ route('admin.settings.edit') }}"><span>⚙</span><strong>Website settings</strong><small>Brand, defaults, and stores</small></a>
                        @endcan
                        @if (auth()->user()->hasPermission(App\Enums\UserPermission::UsePointOfSale))
                            <a href="{{ route('pos.register') }}"><span>₹</span><strong>Point of Sale</strong><small>Open the sales register</small></a>
                        @endif
                    </div>
                </div>
            </article>
        </div>
    </section>

    <section class="row g-4">
        @if (auth()->user()->isAdmin())
            <div class="col-12 col-xl-7">
                <article class="admin-card card h-100">
                    <div class="card-body p-4">
                        <span class="dashboard-section-kicker">Administration</span>
                        <h2 class="h5 fw-bold mb-3">Recent audit activity</h2>
                        <div class="dashboard-activity-list">
                            @forelse ($recentAuditLogs as $log)
                                <div class="dashboard-activity-item">
                                    <span class="dashboard-activity-dot" aria-hidden="true"></span>
                                    <div><strong>{{ str($log->event)->replace(['.', '_'], ' ')->headline() }}</strong><span>{{ $log->actor?->name ?? 'System' }} · {{ $log->created_at->diffForHumans() }}</span></div>
                                </div>
                            @empty
                                <p class="dashboard-empty-state mb-0">No audit activity has been recorded yet.</p>
                            @endforelse
                        </div>
                    </div>
                </article>
            </div>
        @endif

        <div class="col-12 {{ auth()->user()->isAdmin() ? 'col-xl-5' : '' }}">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <span class="dashboard-section-kicker">Module readiness</span>
                    <h2 class="h5 fw-bold mb-3">System status</h2>
                    <div class="dashboard-module-list">
                        <div><span class="dashboard-status-dot is-live"></span><strong>Catalogue & variants</strong><span class="badge text-bg-success">Live</span></div>
                        <div><span class="dashboard-status-dot is-live"></span><strong>Two-store inventory</strong><span class="badge text-bg-success">Live</span></div>
                        <div><span class="dashboard-status-dot is-live"></span><strong>Customers & staff</strong><span class="badge text-bg-success">Live</span></div>
                        <div><span class="dashboard-status-dot is-preview"></span><strong>Storefront checkout</strong><span class="badge text-bg-warning">In progress</span></div>
                        <div><span class="dashboard-status-dot is-live"></span><strong>Point of Sale</strong><span class="badge text-bg-success">Live</span></div>
                        <div><span class="dashboard-status-dot"></span><strong>Returns & reports</strong><span class="badge text-bg-secondary">Pending</span></div>
                    </div>
                </div>
            </article>
        </div>
    </section>
@endsection
