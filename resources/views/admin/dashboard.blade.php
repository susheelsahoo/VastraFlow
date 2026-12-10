@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('page-subtitle')
    Welcome, {{ auth()->user()->name }}. Choose a module to continue.
@endsection

@section('page-actions')
    <span class="badge rounded-pill text-bg-success px-3 py-2">Secure session active</span>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">CRM</div>
                    <h2 class="h5 fw-bold">Staff Access</h2>
                    <p class="text-admin-muted mb-3">Staff accounts, fixed roles, permissions, status, and cashier store assignment.</p>
                    @can('viewAny', App\Models\User::class)
                        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-admin-primary">Manage staff</a>
                    @else
                        <span class="badge text-bg-success">Role enforced</span>
                    @endcan
                </div>
            </article>
        </div>

        @can('viewAny', App\Models\Customer::class)
            <div class="col-12 col-md-6 col-xl-4">
                <article class="admin-card card h-100">
                    <div class="card-body p-4">
                        <div class="admin-module-icon mb-3" aria-hidden="true">CUS</div>
                        <h2 class="h5 fw-bold">Customers</h2>
                        <p class="text-admin-muted mb-3">Customer profiles, contact details, addresses, and access status.</p>
                        <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-admin-primary">Manage customers</a>
                    </div>
                </article>
            </div>
        @endcan

        @can('viewAny', App\Models\WebsiteSetting::class)
            <div class="col-12 col-md-6 col-xl-4">
                <article class="admin-card card h-100">
                    <div class="card-body p-4">
                        <div class="admin-module-icon mb-3" aria-hidden="true">SET</div>
                        <h2 class="h5 fw-bold">Website Settings</h2>
                        <p class="text-admin-muted mb-3">Business identity, store contacts, receipts, display defaults, and storefront metadata.</p>
                        <a href="{{ route('admin.settings.edit') }}" class="btn btn-sm btn-admin-primary">Manage settings</a>
                    </div>
                </article>
            </div>
        @endcan

        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">CAT</div>
                    <h2 class="h5 fw-bold">Catalogue</h2>
                    <p class="text-admin-muted mb-3">Categories, collections, products, images, publication, and pricing.</p>
                    @can('viewAny', App\Models\Product::class)
                        <a href="{{ route('admin.catalogue.index') }}" class="btn btn-sm btn-admin-primary">Manage catalogue</a>
                    @else
                        <span class="badge text-bg-secondary">Restricted</span>
                    @endcan
                </div>
            </article>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">INV</div>
                    <h2 class="h5 fw-bold">Inventory</h2>
                    <p class="text-admin-muted mb-3">Two-store stock, receiving, adjustments, movements, and alerts.</p>
                    @can('viewAny', App\Models\Inventory::class)
                        <a href="{{ route('admin.inventory.index') }}" class="btn btn-sm btn-admin-primary">Manage inventory</a>
                    @else
                        <span class="badge text-bg-secondary">Restricted</span>
                    @endcan
                </div>
            </article>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">POS</div>
                    <h2 class="h5 fw-bold">Point of Sale</h2>
                    <p class="text-admin-muted mb-3">Barcode sales, cashier sessions, discounts, payments, and receipts.</p>
                    @if (auth()->user()->hasPermission(App\Enums\UserPermission::UsePointOfSale))
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('pos.preview') }}" class="btn btn-sm btn-admin-primary">Open preview</a>
                            <span class="badge text-bg-warning">Client preview</span>
                        </div>
                    @else
                        <span class="badge text-bg-secondary">Restricted</span>
                    @endif
                </div>
            </article>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">ORD</div>
                    <h2 class="h5 fw-bold">Online Orders</h2>
                    <p class="text-admin-muted mb-3">Checkout, fulfilment allocation, reservations, and status management.</p>
                    <span class="badge text-bg-secondary">Planned</span>
                </div>
            </article>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">RPT</div>
                    <h2 class="h5 fw-bold">Reports</h2>
                    <p class="text-admin-muted mb-3">Sales, inventory, returns, refunds, and cashier summaries.</p>
                    <span class="badge text-bg-secondary">Planned</span>
                </div>
            </article>
        </div>
    </div>
@endsection
