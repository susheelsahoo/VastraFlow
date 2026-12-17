@extends('layouts.admin')

@section('title', 'Staff Users')
@section('page-title', 'Staff Users')
@section('page-subtitle', 'Manage fixed staff roles, account access, and cashier store assignments.')

@section('page-actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-admin-primary">Add staff user</a>
@endsection

@section('content')
    <section class="row g-3 mb-4" aria-label="Staff account summary">
        <div class="col-6 col-xl-3">
            <article class="dashboard-stat-card staff-stat-card h-100">
                <span class="dashboard-stat-icon" aria-hidden="true">ST</span>
                <div><span class="dashboard-stat-label">Staff accounts</span><strong class="dashboard-stat-value">{{ number_format((int) $staffSummary->total) }}</strong><span class="dashboard-stat-detail">Across the organization</span></div>
            </article>
        </div>
        <div class="col-6 col-xl-3">
            <article class="dashboard-stat-card staff-stat-card h-100">
                <span class="dashboard-stat-icon dashboard-stat-icon-success" aria-hidden="true">ON</span>
                <div><span class="dashboard-stat-label">Active</span><strong class="dashboard-stat-value">{{ number_format((int) $staffSummary->active) }}</strong><span class="dashboard-stat-detail">Can sign in to assigned tools</span></div>
            </article>
        </div>
        <div class="col-6 col-xl-3">
            <article class="dashboard-stat-card staff-stat-card h-100">
                <span class="dashboard-stat-icon dashboard-stat-icon-warning" aria-hidden="true">OF</span>
                <div><span class="dashboard-stat-label">Disabled</span><strong class="dashboard-stat-value">{{ number_format((int) $staffSummary->inactive) }}</strong><span class="dashboard-stat-detail">Sign-in is turned off</span></div>
            </article>
        </div>
        <div class="col-6 col-xl-3">
            <article class="dashboard-stat-card staff-stat-card h-100">
                <span class="dashboard-stat-icon dashboard-stat-icon-info" aria-hidden="true">CS</span>
                <div><span class="dashboard-stat-label">Cashiers</span><strong class="dashboard-stat-value">{{ number_format((int) $staffSummary->cashiers) }}</strong><span class="dashboard-stat-detail">Assigned to a store</span></div>
            </article>
        </div>
    </section>

    <section class="admin-card card staff-filter-card mb-4" aria-labelledby="staff-filter-heading">
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3 mb-3">
                <div>
                    <span class="dashboard-section-kicker">Staff directory</span>
                    <h2 id="staff-filter-heading" class="h5 fw-bold mb-1">Find a staff account</h2>
                    <p class="small text-admin-muted mb-0">Search by name or email, then narrow by role and access status.</p>
                </div>
                @if (request()->hasAny(['search', 'role', 'status']))
                    <a href="{{ route('admin.users.index') }}" class="staff-clear-link">Clear all filters</a>
                @endif
            </div>
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-xl-5">
                    <label for="search" class="form-label fw-semibold">Name or email</label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" maxlength="100" placeholder="Search staff accounts">
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <label for="role" class="form-label fw-semibold">Staff role</label>
                    <select id="role" name="role" class="form-select">
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <label for="status" class="form-label fw-semibold">Access</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All access</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Disabled</option>
                    </select>
                </div>
                <div class="col-12 col-xl-2">
                    <button type="submit" class="btn btn-admin-primary w-100">Apply filters</button>
                </div>
            </form>
        </div>
    </section>

    <section class="admin-card card staff-directory-card overflow-hidden" aria-labelledby="staff-directory-heading">
        <div class="staff-directory-heading">
            <div>
                <span class="dashboard-section-kicker">Accounts and permissions</span>
                <h2 id="staff-directory-heading" class="h5 fw-bold mb-0">Staff users</h2>
            </div>
            <span class="staff-result-count"><strong>{{ number_format($users->total()) }}</strong> {{ str('account')->plural($users->total()) }}</span>
        </div>

        <div class="table-responsive staff-table-wrap">
            <table class="table staff-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Staff member</th>
                        <th scope="col">Role</th>
                        <th scope="col">Store assignment</th>
                        <th scope="col">Account access</th>
                        <th scope="col" class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $staffUser)
                        <tr>
                            <td>
                                <div class="staff-identity">
                                    <span class="staff-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($staffUser->name, 0, 1)) }}</span>
                                    <span class="staff-identity-copy"><strong>{{ $staffUser->name }}</strong><small>{{ $staffUser->email }}</small></span>
                                </div>
                            </td>
                            <td>
                                <span class="staff-role-label">{{ $staffUser->role?->label() ?? 'Unassigned' }}</span>
                            </td>
                            <td><span class="staff-store-label">{{ $staffUser->store?->name ?? 'All stores' }}</span></td>
                            <td>
                                <span @class(['staff-access-pill', 'is-active' => $staffUser->is_active, 'is-disabled' => ! $staffUser->is_active])>
                                    <i aria-hidden="true"></i>{{ $staffUser->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.users.edit', $staffUser) }}" class="btn btn-sm btn-outline-secondary staff-edit-button">Edit account</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="staff-empty-state">
                                    <span class="staff-empty-icon" aria-hidden="true">ST</span>
                                    <h3>No staff accounts found</h3>
                                    <p>{{ request()->hasAny(['search', 'role', 'status']) ? 'Try adjusting your filters, or clear them to see all staff accounts.' : 'Add a staff account to give your team access to the Admin or POS screens.' }}</p>
                                    @if (request()->hasAny(['search', 'role', 'status']))
                                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Clear filters</a>
                                    @else
                                        <a href="{{ route('admin.users.create') }}" class="btn btn-admin-primary">Add staff user</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer bg-white px-3 px-lg-4 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </section>
@endsection
