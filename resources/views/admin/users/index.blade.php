@extends('layouts.admin')

@section('title', 'Staff Users')
@section('page-title', 'Staff Users')
@section('page-subtitle', 'Manage fixed staff roles, account access, and cashier store assignments.')

@section('page-actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-admin-primary">Add staff user</a>
@endsection

@section('content')
    <div class="admin-card card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="search" class="form-label fw-semibold">Search</label>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="{{ request('search') }}"
                        class="form-control"
                        placeholder="Name or email address"
                    >
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="role" class="form-label fw-semibold">Role</label>
                    <select id="role" name="role" class="form-select">
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(request('role') === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="status" class="form-label fw-semibold">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-admin-primary flex-grow-1">Filter</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Staff member</th>
                        <th scope="col">Role</th>
                        <th scope="col">Assigned store</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $staffUser)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $staffUser->name }}</div>
                                <div class="small text-admin-muted">{{ $staffUser->email }}</div>
                            </td>
                            <td>{{ $staffUser->role?->label() ?? 'Unassigned' }}</td>
                            <td>{{ $staffUser->store?->name ?? 'All stores' }}</td>
                            <td>
                                <span @class(['badge', 'text-bg-success' => $staffUser->is_active, 'text-bg-secondary' => ! $staffUser->is_active])>
                                    {{ $staffUser->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('admin.users.edit', $staffUser) }}" class="btn btn-sm btn-outline-secondary">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-5 text-center text-admin-muted">No staff accounts match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer bg-white px-4 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
