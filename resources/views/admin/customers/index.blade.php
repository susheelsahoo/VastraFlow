@extends('layouts.admin')

@section('title', 'Customers')
@section('page-title', 'Customers')
@section('page-subtitle', 'Search and manage customer profiles, contact details, addresses, and access status.')

@section('page-actions')
    @can('create', App\Models\Customer::class)
        <a href="{{ route('admin.customers.create') }}" class="btn btn-admin-primary">Add customer</a>
    @endcan
@endsection

@section('content')
    <div class="admin-card card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.customers.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-7">
                    <label for="search" class="form-label fw-semibold">Search</label>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="{{ request('search') }}"
                        class="form-control"
                        maxlength="100"
                        placeholder="Name, email address, or phone number"
                    >
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="status" class="form-label fw-semibold">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-admin-primary flex-grow-1">Filter</button>
                    <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Customer</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Addresses</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $customer->first_name }} {{ $customer->last_name }}</div>
                                <div class="small text-admin-muted">{{ $customer->public_id }}</div>
                            </td>
                            <td>
                                <div>{{ $customer->email ?? 'No email address' }}</div>
                                <div class="small text-admin-muted">{{ $customer->phone ?? 'No phone number' }}</div>
                            </td>
                            <td>{{ $customer->addresses_count }}</td>
                            <td>
                                <span @class(['badge', 'text-bg-success' => $customer->is_active, 'text-bg-secondary' => ! $customer->is_active])>
                                    {{ $customer->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-5 text-center text-admin-muted">No customers match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="card-footer bg-white px-4 py-3">{{ $customers->links() }}</div>
        @endif
    </div>
@endsection
