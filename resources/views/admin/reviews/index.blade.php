@extends('layouts.admin')

@section('title', 'Product Reviews')
@section('page-title', 'Product Reviews')
@section('page-subtitle', 'Review customer feedback before it appears on product pages.')

@section('content')
    <div class="admin-card card mb-4"><div class="card-body">
        <form method="GET" action="{{ route('admin.reviews.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-sm-8 col-md-5">
                <label for="status" class="form-label fw-semibold">Review status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All reviews</option>
                    <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-admin-primary" type="submit">Filter</button> <a href="{{ route('admin.reviews.index') }}" class="btn btn-outline-secondary">Clear</a></div>
        </form>
    </div></div>

    <div class="admin-card card overflow-hidden"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th class="ps-4">Review</th><th>Product</th><th>Rating</th><th>Submitted</th><th>Status</th><th class="text-end pe-4">Actions</th></tr></thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td class="ps-4" style="min-width: 300px"><div class="fw-semibold">{{ $review->title ?: 'Customer review' }}</div><div>{{ $review->body }}</div><div class="small text-admin-muted">{{ $review->reviewer_name }}{{ $review->reviewer_email ? ' · '.$review->reviewer_email : '' }}</div></td>
                        <td>{{ $review->product?->name ?? 'Product removed' }}</td>
                        <td>{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</td>
                        <td>{{ $review->created_at->format('d M Y') }}</td>
                        <td><span @class(['badge', 'text-bg-success' => $review->is_approved, 'text-bg-warning' => ! $review->is_approved])>{{ $review->is_approved ? 'Approved' : 'Pending' }}</span></td>
                        <td class="text-end pe-4"><div class="d-inline-flex gap-2">
                            @can('update', $review)
                                <form method="POST" action="{{ route('admin.reviews.update', $review) }}">@csrf @method('PATCH')
                                    <input type="hidden" name="is_approved" value="{{ $review->is_approved ? 0 : 1 }}">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $review->is_approved ? 'Unpublish' : 'Approve' }}</button>
                                </form>
                            @endcan
                            @can('delete', $review)
                                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" onsubmit="return confirm('Delete this review?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
                            @endcan
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-5 text-center text-admin-muted">No product reviews found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($reviews->hasPages())<div class="card-footer bg-white px-4 py-3">{{ $reviews->links() }}</div>@endif
    </div>
@endsection
