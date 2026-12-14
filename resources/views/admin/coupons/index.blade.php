@extends('layouts.admin')

@section('title', 'Coupons')
@section('page-title', 'Coupons')
@section('page-subtitle', 'Manage discount codes, schedules, and redemption limits.')

@section('page-actions')
    @can('create', App\Models\Coupon::class)
        <a href="{{ route('admin.coupons.create') }}" class="btn btn-admin-primary">Add coupon</a>
    @endcan
@endsection

@section('content')
    <div class="admin-card card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.coupons.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-7">
                    <label for="search" class="form-label fw-semibold">Search</label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Code or name">
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <label for="status" class="form-label fw-semibold">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-2 d-flex gap-2">
                    <button class="btn btn-admin-primary flex-grow-1" type="submit">Filter</button>
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="ps-4">Coupon</th><th>Discount</th><th>Usage</th><th>Schedule</th><th>Status</th><th class="text-end pe-4">Actions</th>
                </tr></thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td class="ps-4"><div class="fw-semibold">{{ $coupon->code }}</div><div class="small text-admin-muted">{{ $coupon->name }}</div></td>
                            <td>{{ $coupon->discount_type === 'percentage' ? rtrim(rtrim($coupon->discount_value, '0'), '.') . '%' : '₹' . $coupon->discount_value }}</td>
                            <td>{{ $coupon->usage_count }}{{ $coupon->usage_limit ? ' / ' . $coupon->usage_limit : '' }}</td>
                            <td class="small">{{ $coupon->starts_at?->format('d M Y H:i') ?? 'Anytime' }}<br>{{ $coupon->ends_at?->format('d M Y H:i') ?? 'No end date' }}</td>
                            <td><span @class(['badge', 'text-bg-success' => $coupon->is_active, 'text-bg-secondary' => ! $coupon->is_active])>{{ $coupon->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end pe-4"><div class="d-inline-flex gap-2">
                                @can('update', $coupon)<a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-secondary">Edit</a>@endcan
                                @can('delete', $coupon)
                                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete this coupon?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @endcan
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-5 text-center text-admin-muted">No coupons match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($coupons->hasPages())<div class="card-footer bg-white px-4 py-3">{{ $coupons->links() }}</div>@endif
    </div>
@endsection
