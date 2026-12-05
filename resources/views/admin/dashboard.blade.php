@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-uppercase small fw-semibold text-admin-muted mb-1">Administration</p>
            <h1 class="h2 fw-bold mb-1">Dashboard</h1>
            <p class="text-admin-muted mb-0">Welcome, {{ auth()->user()->name }}. Choose a module to continue.</p>
        </div>
        <span class="badge rounded-pill text-bg-success px-3 py-2">Secure session active</span>
    </div>

    <div class="row g-4">
        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">CRM</div>
                    <h2 class="h5 fw-bold">Customer Management</h2>
                    <p class="text-admin-muted mb-3">Customer profiles, addresses, search, and order history.</p>
                    <span class="badge text-bg-warning">Next module</span>
                </div>
            </article>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">CAT</div>
                    <h2 class="h5 fw-bold">Catalogue</h2>
                    <p class="text-admin-muted mb-3">Categories, collections, products, variants, images, and pricing.</p>
                    <span class="badge text-bg-secondary">Planned</span>
                </div>
            </article>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">INV</div>
                    <h2 class="h5 fw-bold">Inventory</h2>
                    <p class="text-admin-muted mb-3">Two-store stock, receiving, adjustments, movements, and alerts.</p>
                    <span class="badge text-bg-secondary">Planned</span>
                </div>
            </article>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <article class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="admin-module-icon mb-3" aria-hidden="true">POS</div>
                    <h2 class="h5 fw-bold">Point of Sale</h2>
                    <p class="text-admin-muted mb-3">Barcode sales, cashier sessions, discounts, payments, and receipts.</p>
                    <span class="badge text-bg-secondary">Planned</span>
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
