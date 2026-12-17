@extends('layouts.admin')

@section('title', 'Product Collections')
@section('page-title', 'Product Collections')
@section('page-subtitle', 'Curate seasonal, promotional, and new-arrival product groups.')

@section('page-actions')
    @can('create', App\Models\ProductCollection::class)
        <a href="{{ route('admin.collections.create') }}" class="btn btn-admin-primary">Add collection</a>
    @endcan
@endsection

@section('content')

    <div class="admin-card card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.collections.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-7">
                    <label for="search" class="form-label fw-semibold">Search</label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Collection name">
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
                    <a href="{{ route('admin.collections.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Collection</th>
                        <th scope="col">Products</th>
                        <th scope="col">Merchandising</th>
                        <th scope="col">Order</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($collections as $collection)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $collection->name }}</div>
                                <div class="small text-admin-muted">{{ $collection->slug }}</div>
                            </td>
                            <td>{{ $collection->products_count }}</td>
                            <td>{{ $collection->is_new_arrival ? 'New arrivals' : 'Standard' }}</td>
                            <td>{{ $collection->sort_order }}</td>
                            <td>
                                <span @class(['badge', 'text-bg-success' => $collection->is_active, 'text-bg-secondary' => ! $collection->is_active])>
                                    {{ $collection->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-2">
                                    @can('update', $collection)
                                        <a href="{{ route('admin.collections.edit', $collection) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    @endcan
                                    @can('delete', $collection)
                                        <form method="POST" action="{{ route('admin.collections.destroy', $collection) }}" onsubmit="return confirm('Delete this collection? Products will remain in the catalogue.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-5 text-center text-admin-muted">No collections match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($collections->hasPages())
            <div class="card-footer bg-white px-4 py-3">{{ $collections->links() }}</div>
        @endif
    </div>
@endsection
