@php
    $editing = isset($product);
    $selectedCollectionIds = array_map('intval', old('collection_ids', $editing ? $product->collections->modelKeys() : []));
    $emptyQuantities = $stores->mapWithKeys(fn ($store) => [$store->id => 0])->all();
    $variantRows = old('variants');
    if ($variantRows === null) {
        $variantRows = $editing && $product->variants->isNotEmpty()
            ? $product->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'size' => $variant->size,
                'colour' => $variant->colour,
                'quantities' => $variant->inventories->pluck('quantity_on_hand', 'store_id')->all() + $emptyQuantities,
            ])->values()->all()
            : [['id' => null, 'size' => '', 'colour' => '', 'quantities' => $emptyQuantities]];
    }
@endphp

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="admin-card card">
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label for="name" class="form-label fw-semibold">Product name</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $product->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" maxlength="200" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="price" class="form-label fw-semibold">Price (INR, GST included)</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" id="price" name="price" value="{{ old('price', $product->price ?? '') }}" class="form-control @error('price') is-invalid @enderror" min="0" max="9999999999.99" step="0.01" required>
                            @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="slug" class="form-label fw-semibold">Slug</label>
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $product->slug ?? '') }}" class="form-control @error('slug') is-invalid @enderror" maxlength="220" placeholder="Generated from the name when left blank">
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Description</label>
                        <textarea id="description" name="description" rows="8" class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description ?? '') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="category_id" class="form-label fw-semibold">Category</label>
                        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            <option value="">Select a category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $category->id)>
                                    {{ $category->name }}{{ $category->is_active ? '' : ' (inactive)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="classification" class="form-label fw-semibold">Classification</label>
                        <select id="classification" name="classification" class="form-select @error('classification') is-invalid @enderror" required>
                            @foreach ($classifications as $classification)
                                <option value="{{ $classification->value }}" @selected(old('classification', $product->classification?->value ?? '') === $classification->value)>{{ $classification->label() }}</option>
                            @endforeach
                        </select>
                        @error('classification')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="status" class="form-label fw-semibold">Publication</label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $product->status?->value ?? App\Enums\ProductStatus::Draft->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <fieldset>
                            <legend class="form-label fw-semibold">Collections</legend>
                            <div class="row g-2">
                                @forelse ($collections as $collection)
                                    <div class="col-12 col-sm-6 col-lg-4">
                                        <div class="form-check border rounded p-3 ps-5 h-100">
                                            <input type="checkbox" id="collection_{{ $collection->id }}" name="collection_ids[]" value="{{ $collection->id }}" class="form-check-input" @checked(in_array($collection->id, $selectedCollectionIds, true))>
                                            <label for="collection_{{ $collection->id }}" class="form-check-label">{{ $collection->name }}</label>
                                        </div>
                                    </div>
                                @empty
                                    <p class="small text-admin-muted mb-0">No collections have been created.</p>
                                @endforelse
                            </div>
                            @error('collection_ids')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                        </fieldset>
                    </div>
                    <div class="col-12">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h2 class="h5 fw-bold mb-1">Sizes, colours, and quantities</h2>
                                <p class="small text-admin-muted mb-0">Create each sellable size and colour combination, then enter stock separately for both stores.</p>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-add-variant>Add one variant</button>
                        </div>

                        <div class="border rounded bg-light p-3 mb-3">
                            <div class="row g-3 align-items-end">
                                <div class="col-12 col-md-5">
                                    <label for="variant_colours" class="form-label fw-semibold">Available colours</label>
                                    <input type="text" id="variant_colours" class="form-control" placeholder="Wine, Black, Emerald" data-variant-colours>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label for="variant_sizes" class="form-label fw-semibold">Available sizes</label>
                                    <input type="text" id="variant_sizes" class="form-control" placeholder="S, M, L, XL" data-variant-sizes>
                                </div>
                                <div class="col-12 col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-primary" data-generate-variants>Generate</button>
                                </div>
                            </div>
                            <p class="small text-admin-muted mb-0 mt-2">Enter comma-separated values. Generate creates every missing colour and size combination; then add its unique SKU, barcode, and store quantities.</p>
                            <div class="small mt-2" data-variant-generator-feedback aria-live="polite"></div>
                        </div>

                        <div class="d-grid gap-3" data-variant-list data-next-index="{{ count($variantRows) }}">
                            @foreach ($variantRows as $index => $variant)
                                @include('admin.catalogue.products.partials.variant-row', ['variant' => $variant, 'index' => $index])
                            @endforeach
                        </div>
                        @error('variants')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

                        <template data-variant-template>
                            @include('admin.catalogue.products.partials.variant-row', [
                                'variant' => ['id' => null, 'sku' => '', 'barcode' => '', 'size' => '', 'colour' => '', 'quantities' => $emptyQuantities],
                                'index' => '__INDEX__',
                            ])
                        </template>

                        @if ($editing)
                            <div class="mt-3">
                                <label for="inventory_note" class="form-label fw-semibold">Quantity adjustment note</label>
                                <textarea id="inventory_note" name="inventory_note" rows="2" class="form-control @error('inventory_note') is-invalid @enderror" maxlength="500" placeholder="Required when changing an existing store quantity">{{ old('inventory_note') }}</textarea>
                                @error('inventory_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="admin-card card mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold">Product images</h2>
                <p class="small text-admin-muted">Upload up to 8 JPG, PNG, or WebP images. Maximum 5 MB each.</p>
                <input type="file" id="images" name="images[]" class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" multiple>
                @error('images')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @error('images.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        @if ($editing && $product->images->isNotEmpty())
            <div class="admin-card card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Existing images</h2>
                    <div class="d-grid gap-3">
                        @foreach ($product->images as $image)
                            <div class="border rounded p-3">
                                <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" class="catalogue-image-preview mb-3">
                                <label for="image_sort_order_{{ $image->id }}" class="form-label small fw-semibold">Display order</label>
                                <input type="number" id="image_sort_order_{{ $image->id }}" name="image_sort_order[{{ $image->id }}]" value="{{ old('image_sort_order.'.$image->id, $image->sort_order) }}" class="form-control form-control-sm" min="0">
                                <div class="form-check mt-2">
                                    <input type="checkbox" id="remove_image_{{ $image->id }}" name="remove_image_ids[]" value="{{ $image->id }}" class="form-check-input">
                                    <label for="remove_image_{{ $image->id }}" class="form-check-label small text-danger">Remove image</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('remove_image_ids')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </div>
            </div>
        @endif
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-4">
    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-admin-primary">{{ $submitLabel }}</button>
</div>
