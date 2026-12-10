@extends('layouts.admin')

@section('title', 'Customer Details')
@section('page-title', $customer->first_name . ' ' . $customer->last_name)
@section('page-subtitle', 'Customer profile and retained address records.')

@section('page-actions')
    <div class="d-flex gap-2">
        <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-secondary">Back to customers</a>
        @can('update', $customer)
            <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-admin-primary">Edit customer</a>
        @endcan
    </div>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-12 col-xl-4">
            <section class="admin-card card h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Profile</h2>
                            <div class="small text-admin-muted">{{ $customer->public_id }}</div>
                        </div>
                        <span @class(['badge', 'text-bg-success' => $customer->is_active, 'text-bg-secondary' => ! $customer->is_active])>
                            {{ $customer->is_active ? 'Active' : 'Disabled' }}
                        </span>
                    </div>
                    <dl class="mb-0">
                        <dt class="small text-admin-muted">Email address</dt>
                        <dd>{{ $customer->email ?? 'Not provided' }}</dd>
                        <dt class="small text-admin-muted mt-3">Phone number</dt>
                        <dd class="mb-0">{{ $customer->phone ?? 'Not provided' }}</dd>
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-8">
            <section class="admin-card card">
                <div class="card-header bg-white p-4">
                    <h2 class="h5 fw-bold mb-1">Addresses</h2>
                    <p class="small text-admin-muted mb-0">{{ $customer->addresses->count() }} retained address record(s).</p>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        @forelse ($customer->addresses as $address)
                            <div class="col-12 col-md-6">
                                <article class="border rounded-3 p-3 h-100">
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <h3 class="h6 fw-bold mb-0 me-auto">{{ $address->label ?: 'Address' }}</h3>
                                        @if ($address->is_default_billing)<span class="badge text-bg-light">Billing</span>@endif
                                        @if ($address->is_default_shipping)<span class="badge text-bg-light">Shipping</span>@endif
                                    </div>
                                    <address class="mb-0 small">
                                        <strong>{{ $address->recipient_name }}</strong><br>
                                        {{ $address->address_line_1 }}<br>
                                        @if ($address->address_line_2){{ $address->address_line_2 }}<br>@endif
                                        {{ $address->city }}, {{ $address->state }} {{ $address->postal_code }}<br>
                                        {{ $address->country }}
                                        @if ($address->phone)<br>{{ $address->phone }}@endif
                                    </address>
                                </article>
                            </div>
                        @empty
                            <div class="col-12 text-center text-admin-muted py-4">No addresses have been added.</div>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="admin-card card mt-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold">Order history</h2>
                    <p class="text-admin-muted mb-0">Customer order history will appear here when the online order module is implemented.</p>
                </div>
            </section>
        </div>
    </div>
@endsection
