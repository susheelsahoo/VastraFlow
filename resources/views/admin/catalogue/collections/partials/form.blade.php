<div class="admin-card card">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-12 col-md-8">
                <label for="name" class="form-label fw-semibold">Name</label>
                <input type="text" id="name" name="name" value="{{ old('name', $collection->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" maxlength="150" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-4">
                <label for="sort_order" class="form-label fw-semibold">Sort order</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $collection->sort_order ?? 0) }}" class="form-control @error('sort_order') is-invalid @enderror" min="0" required>
                @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label for="slug" class="form-label fw-semibold">Slug</label>
                <input type="text" id="slug" name="slug" value="{{ old('slug', $collection->slug ?? '') }}" class="form-control @error('slug') is-invalid @enderror" maxlength="170" placeholder="Generated from the name when left blank">
                @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label for="description" class="form-label fw-semibold">Description</label>
                <textarea id="description" name="description" rows="5" class="form-control @error('description') is-invalid @enderror">{{ old('description', $collection->description ?? '') }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <input type="hidden" name="is_new_arrival" value="0">
                <div class="form-check form-switch">
                    <input type="checkbox" id="is_new_arrival" name="is_new_arrival" value="1" class="form-check-input" @checked((bool) old('is_new_arrival', $collection->is_new_arrival ?? false))>
                    <label for="is_new_arrival" class="form-check-label fw-semibold">New-arrival collection</label>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <input type="hidden" name="is_active" value="0">
                <div class="form-check form-switch">
                    <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input" @checked((bool) old('is_active', $collection->is_active ?? true))>
                    <label for="is_active" class="form-check-label fw-semibold">Active</label>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
        <a href="{{ route('admin.collections.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-admin-primary">{{ $submitLabel }}</button>
    </div>
</div>
