@php($editing = isset($collection))

<div class="category-editor-layout">
    <div class="category-editor-main">
        <section class="admin-card card category-editor-card" aria-labelledby="collection-details-heading">
            <div class="category-editor-section-heading">
                <span class="category-editor-section-icon" aria-hidden="true">01</span>
                <div>
                    <h2 id="collection-details-heading">Collection details</h2>
                    <p>Set a clear name and decide how this product group appears in the shop.</p>
                </div>
            </div>
            <div class="card-body p-3 p-lg-4">
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label for="name" class="form-label fw-semibold">Collection name</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $collection->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" maxlength="150" placeholder="e.g. Festive Edit" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="sort_order" class="form-label fw-semibold">Display order</label>
                        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $collection->sort_order ?? 0) }}" class="form-control @error('sort_order') is-invalid @enderror" min="0" required>
                        <div class="form-text">Smaller numbers appear first.</div>
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="slug" class="form-label fw-semibold">URL slug</label>
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $collection->slug ?? '') }}" class="form-control @error('slug') is-invalid @enderror" maxlength="170" placeholder="Generated from the collection name when blank">
                        <div class="form-text">Used to identify this collection in the storefront.</div>
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Description <span class="text-admin-muted fw-normal">Optional</span></label>
                        <textarea id="description" name="description" rows="4" maxlength="5000" class="form-control @error('description') is-invalid @enderror" placeholder="Describe the products in this collection">{{ old('description', $collection->description ?? '') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="is_new_arrival" value="0">
                        <label class="category-active-toggle">
                            <span class="form-check form-switch mb-0">
                                <input type="checkbox" id="is_new_arrival" name="is_new_arrival" value="1" class="form-check-input" @checked((bool) old('is_new_arrival', $collection->is_new_arrival ?? false))>
                            </span>
                            <span><strong>Mark as a new-arrival collection</strong><small>Highlight this group in new-arrival merchandising.</small></span>
                        </label>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="is_active" value="0">
                        <label class="category-active-toggle">
                            <span class="form-check form-switch mb-0">
                                <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input" @checked((bool) old('is_active', $collection->is_active ?? true))>
                            </span>
                            <span><strong>Show this collection on the storefront</strong><small>Inactive collections stay in Admin but are hidden from customers.</small></span>
                        </label>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <aside class="category-editor-aside">
        <section class="category-editor-tip collection-editor-preview">
            <span class="dashboard-section-kicker">Storefront preview</span>
            <div class="category-editor-tip-icon" aria-hidden="true">CO</div>
            <h2>{{ old('name', $collection->name ?? 'Your collection') }}</h2>
            <p>{{ old('description', $collection->description ?? 'Products assigned to this collection will appear together for customers.') }}</p>
            <div class="category-editor-tip-row"><span>Collection type</span><strong>{{ (bool) old('is_new_arrival', $collection->is_new_arrival ?? false) ? 'New arrivals' : 'Standard' }}</strong></div>
            <div class="category-editor-tip-row"><span>Display order</span><strong>{{ old('sort_order', $collection->sort_order ?? 0) }}</strong></div>
            <div class="category-editor-tip-row"><span>Visibility</span><strong>{{ (bool) old('is_active', $collection->is_active ?? true) ? 'Active' : 'Hidden' }}</strong></div>
        </section>
    </aside>
</div>

<div class="category-editor-actions">
    <a href="{{ route('admin.collections.index') }}" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-admin-primary">{{ $submitLabel }}</button>
</div>
