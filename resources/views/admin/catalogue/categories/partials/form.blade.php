@php($editing = isset($category))

<div class="category-editor-layout">
    <div class="category-editor-main">
        <section class="admin-card card category-editor-card" aria-labelledby="category-details-heading">
            <div class="category-editor-section-heading">
                <span class="category-editor-section-icon" aria-hidden="true">01</span>
                <div>
                    <h2 id="category-details-heading">Category details</h2>
                    <p>Set a clear name and control where this category appears in the shop.</p>
                </div>
            </div>
            <div class="card-body p-3 p-lg-4">
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label for="name" class="form-label fw-semibold">Category name</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $category->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" maxlength="150" placeholder="e.g. Stitched suits" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="sort_order" class="form-label fw-semibold">Home page order</label>
                        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="form-control @error('sort_order') is-invalid @enderror" min="0" required>
                        <div class="form-text">Smaller numbers appear first.</div>
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="slug" class="form-label fw-semibold">URL slug</label>
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $category->slug ?? '') }}" class="form-control @error('slug') is-invalid @enderror" maxlength="170" placeholder="Generated from the category name when blank">
                        <div class="form-text">Used to identify the category in the storefront.</div>
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Short description <span class="text-admin-muted fw-normal">Optional</span></label>
                        <textarea id="description" name="description" rows="4" maxlength="5000" class="form-control @error('description') is-invalid @enderror" placeholder="A brief line shown below this category on the home page">{{ old('description', $category->description ?? '') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="is_active" value="0">
                        <label class="category-active-toggle">
                            <span class="form-check form-switch mb-0">
                                <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input" @checked((bool) old('is_active', $category->is_active ?? true))>
                            </span>
                            <span><strong>Show this category on the storefront</strong><small>Inactive categories stay in Admin but are hidden from customers.</small></span>
                        </label>
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-card card category-editor-card" aria-labelledby="category-image-heading">
            <div class="category-editor-section-heading">
                <span class="category-editor-section-icon" aria-hidden="true">02</span>
                <div>
                    <h2 id="category-image-heading">Home page image</h2>
                    <p>Choose the image customers see in the Shop by Category section.</p>
                </div>
            </div>
            <div class="card-body p-3 p-lg-4">
                <div class="category-image-editor">
                    <div class="category-image-preview" data-category-image-preview>
                        @if ($editing && $category->image_path)
                            <img src="{{ Storage::disk('public')->url($category->image_path) }}" alt="Current {{ $category->name }} category image" data-category-image-preview-image>
                        @else
                            <div class="category-image-preview-empty" data-category-image-preview-empty>
                                <span aria-hidden="true">IMG</span>
                                <strong>Category cover</strong>
                                <small>Preview will appear here</small>
                            </div>
                        @endif
                    </div>
                    <div class="category-image-upload-copy">
                        <label for="image" class="form-label fw-semibold">Upload category image</label>
                        <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror" data-category-image-input>
                        <div class="form-text">JPG, PNG, or WebP. Maximum file size: 5 MB. A landscape image works best.</div>
                        @error('image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        @if ($editing && $category->image_path)
                            <label class="form-check mt-3">
                                <input type="checkbox" name="remove_image" value="1" class="form-check-input" @checked((bool) old('remove_image'))>
                                <span class="form-check-label">Remove current image</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>

    <aside class="category-editor-aside">
        <section class="category-editor-tip">
            <span class="dashboard-section-kicker">Storefront preview</span>
            <div class="category-editor-tip-icon" aria-hidden="true">↗</div>
            <h2>Your category card</h2>
            <p>The image, category name, and short description are shown together on the storefront home page.</p>
            <div class="category-editor-tip-row"><span>Image shape</span><strong>Landscape</strong></div>
            <div class="category-editor-tip-row"><span>Sort order</span><strong>Lowest first</strong></div>
            <div class="category-editor-tip-row"><span>Visibility</span><strong>Active only</strong></div>
        </section>
    </aside>
</div>

<div class="category-editor-actions">
    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-admin-primary">{{ $submitLabel }}</button>
</div>
