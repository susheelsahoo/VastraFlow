@extends('layouts.admin')

@section('title', 'Catalogue Categories')
@section('page-title', 'Catalogue Categories')
@section('page-subtitle', 'Organize products into ordered, publication-ready categories.')

@section('page-actions')
    @can('create', App\Models\Category::class)
        <a href="{{ route('admin.categories.create') }}" class="btn btn-admin-primary">Add category</a>
    @endcan
@endsection

@section('content')

    <div class="admin-card card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.categories.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-7">
                    <label for="search" class="form-label fw-semibold">Search</label>
                    <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Category name">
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
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Category</th>
                        <th scope="col">Products</th>
                        <th scope="col">Order</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $category->name }}</div>
                                <div class="small text-admin-muted">{{ $category->slug }}</div>
                            </td>
                            <td>{{ $category->products_count }}</td>
                            <td>{{ $category->sort_order }}</td>
                            <td>
                                <span @class(['badge', 'text-bg-success' => $category->is_active, 'text-bg-secondary' => ! $category->is_active])>
                                    {{ $category->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-2">
                                    @can('update', $category)
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    @endcan
                                    @can('delete', $category)
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" @disabled($category->products_count > 0)>Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-5 text-center text-admin-muted">No categories match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())
            <div class="card-footer bg-white px-4 py-3">{{ $categories->links() }}</div>
        @endif
    </div>
@endsection
