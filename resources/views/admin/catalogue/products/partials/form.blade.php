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
    $selectedColours = collect($variantRows)->pluck('colour')->filter()->map(fn ($colour) => mb_strtolower($colour))->all();
    $selectedSizes = collect($variantRows)->pluck('size')->filter()->map(fn ($size) => mb_strtolower($size))->all();
@endphp

<div class="row g-4 product-editor-layout">
    <div class="col-12 col-xl-8 product-editor-main">
        <section class="admin-card card product-editor-card">
            <header class="product-editor-section-heading">
                <div class="product-editor-section-icon" aria-hidden="true">01</div>
                <div><span class="dashboard-section-kicker">Product information</span><h2 class="h5 fw-bold mb-0">Details and pricing</h2></div>
            </header>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label for="name" class="form-label fw-semibold">Product name</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $product->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" maxlength="200" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="original_price" class="form-label fw-semibold">Actual price / MRP (INR)</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" id="original_price" name="original_price" value="{{ old('original_price', $product->original_price ?? $product->price ?? '') }}" class="form-control @error('original_price') is-invalid @enderror" min="0" max="9999999999.99" step="0.01" required>
                            @error('original_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Shown as the original price when higher than selling price.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="price" class="form-label fw-semibold">Selling price (INR, GST included)</label>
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
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? request('category_id', '')) === (string) $category->id)>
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
                        @if ($editing)
                            <label for="status" class="form-label fw-semibold">Publication</label>
                            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" @selected(old('status', $product->status->value) === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @else
                            <span class="form-label fw-semibold d-block">Initial publication</span>
                            <input type="hidden" name="status" value="{{ App\Enums\ProductStatus::Draft->value }}">
                            <div class="product-publication-draft" id="initial_status">
                                <span class="catalogue-status is-draft"><i aria-hidden="true"></i>Draft</span>
                                <small>New products stay hidden until you review and publish them.</small>
                            </div>
                        @endif
                    </div>
                    <div class="col-12 product-editor-subsection">
                        <fieldset>
                            <legend class="form-label fw-semibold">Merchandising collections</legend>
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
                    <div class="col-12 product-editor-subsection">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <span class="dashboard-section-kicker">Variant setup</span>
                                <h2 class="h5 fw-bold mb-1">Sizes, colours, and store stock</h2>
                                <p class="small text-admin-muted mb-0">Each size and colour combination gets a unique SKU, barcode, and store quantities. Leave the identifiers blank to generate them automatically.</p>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-add-variant>Add one variant</button>
                        </div>

                        <div class="variant-generator-panel mb-3">
                            <div class="row g-3 align-items-end">
                                <div class="col-12 col-md-5">
                                    <label class="form-label fw-semibold" id="variant_colours_label">Available colours</label>
                                    <details class="variant-multiselect" data-variant-colour-picker>
                                        <summary aria-labelledby="variant_colours_label"><span data-multiselect-summary>Choose colours</span><i aria-hidden="true"></i></summary>
                                        <div class="variant-multiselect-menu">
                                            <div class="variant-multiselect-options">
                                                @foreach ($colourOptions as $colourOption)
                                                    <label><input type="checkbox" value="{{ $colourOption }}" @checked(in_array(mb_strtolower($colourOption), $selectedColours, true))><span>{{ $colourOption }}</span></label>
                                                @endforeach
                                            </div>
                                            <label class="variant-custom-option">Add custom colours
                                                <input type="text" class="form-control form-control-sm" placeholder="e.g. Wine, Emerald" data-variant-colours>
                                            </label>
                                        </div>
                                    </details>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="form-label fw-semibold" id="variant_sizes_label">Available sizes</label>
                                    <details class="variant-multiselect" data-variant-size-picker>
                                        <summary aria-labelledby="variant_sizes_label"><span data-multiselect-summary>Choose sizes</span><i aria-hidden="true"></i></summary>
                                        <div class="variant-multiselect-menu">
                                            <div class="variant-multiselect-options">
                                                @foreach ($sizeOptions as $sizeOption)
                                                    <label><input type="checkbox" value="{{ $sizeOption }}" @checked(in_array(mb_strtolower($sizeOption), $selectedSizes, true))><span>{{ $sizeOption }}</span></label>
                                                @endforeach
                                            </div>
                                            <label class="variant-custom-option">Add custom sizes
                                                <input type="text" class="form-control form-control-sm" placeholder="e.g. 38, 40, Custom" data-variant-sizes>
                                            </label>
                                        </div>
                                    </details>
                                </div>
                                <div class="col-12 col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-primary" data-generate-variants>Generate</button>
                                </div>
                            </div>
                            <p class="small text-admin-muted mb-0 mt-2">Select multiple colours and sizes, then generate every missing combination. You can add custom values too.</p>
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
        </section>
    </div>

    <aside class="col-12 col-xl-4 product-editor-aside">
        <section class="admin-card card product-image-upload-card mb-4">
            <header class="product-editor-section-heading">
                <div class="product-editor-section-icon is-image" aria-hidden="true">02</div>
                <div><span class="dashboard-section-kicker">Product imagery</span><h2 class="h5 fw-bold mb-0">Add images</h2></div>
            </header>
            <div class="card-body p-4">
                <p class="small text-admin-muted">Upload up to 8 JPG, PNG, or WebP images. Maximum 5 MB each.</p>
                <label for="images" class="product-image-dropzone">
                    <span aria-hidden="true">↑</span>
                    <strong>Select product images</strong>
                    <small>JPG, PNG, or WebP · up to 5 MB each</small>
                    <input type="file" id="images" name="images[]" class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" multiple>
                </label>
                @error('images')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @error('images.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </section>

        @if ($editing && $product->images->isNotEmpty())
            <section class="admin-card card product-existing-images-card">
                <header class="product-editor-section-heading">
                    <div class="product-editor-section-icon is-image" aria-hidden="true">{{ $product->images->count() }}</div>
                    <div><span class="dashboard-section-kicker">Current gallery</span><h2 class="h5 fw-bold mb-0">Existing images</h2></div>
                </header>
                <div class="card-body p-4">
                    <div class="d-grid gap-3">
                        @foreach ($product->images as $image)
                            <div class="product-existing-image">
                                <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" class="catalogue-image-preview" loading="lazy" decoding="async">
                                <div class="product-existing-image-controls">
                                <label for="image_sort_order_{{ $image->id }}" class="form-label small fw-semibold">Display order</label>
                                <input type="number" id="image_sort_order_{{ $image->id }}" name="image_sort_order[{{ $image->id }}]" value="{{ old('image_sort_order.'.$image->id, $image->sort_order) }}" class="form-control form-control-sm" min="0">
                                <div class="form-check mt-2">
                                    <input type="checkbox" id="remove_image_{{ $image->id }}" name="remove_image_ids[]" value="{{ $image->id }}" class="form-check-input">
                                    <label for="remove_image_{{ $image->id }}" class="form-check-label small text-danger">Remove image</label>
                                </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('remove_image_ids')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </div>
            </section>
        @endif

        @php
            $pendingVideoPath = old('uploaded_video_path');
            $pendingVideoUrl = $pendingVideoPath ? Storage::disk('public')->url($pendingVideoPath) : null;
            $parseIniBytes = static function (string|false $value): int {
                $raw = trim((string) $value);
                if ($raw === '') {
                    return 2 * 1024 * 1024;
                }
                $unit = strtolower(substr($raw, -1));
                $number = (int) $raw;

                return match ($unit) {
                    'g' => $number * 1024 * 1024 * 1024,
                    'm' => $number * 1024 * 1024,
                    'k' => $number * 1024,
                    default => $number,
                };
            };
            $safeServerBytes = min(
                $parseIniBytes(ini_get('upload_max_filesize')),
                $parseIniBytes(ini_get('post_max_size'))
            );
            $adaptiveChunkBytes = max(524288, min(4194304, (int) floor($safeServerBytes * 0.85)));
        @endphp
        <section class="admin-card card product-image-upload-card mt-4" data-video-uploader data-upload-url="{{ route('admin.products.video-upload') }}" data-chunk-size="{{ $adaptiveChunkBytes }}">
            <header class="product-editor-section-heading">
                <div class="product-editor-section-icon is-image" aria-hidden="true">03</div>
                <div><span class="dashboard-section-kicker">Product video</span><h2 class="h5 fw-bold mb-0">Upload video</h2></div>
            </header>
            <div class="card-body p-4">
                <p class="small text-admin-muted">Uploads immediately in the background when selected (MP4, WebM, or MOV · up to 50 MB). First product image still displays first on the storefront.</p>
                <input type="hidden" name="uploaded_video_path" value="{{ $pendingVideoPath }}" data-video-path-input>

                <label for="product_video_picker" class="product-image-dropzone">
                    <span aria-hidden="true">▶</span>
                    <strong>Select product video</strong>
                    <small>Instant upload · MP4, WebM, or MOV up to 50 MB</small>
                    <input type="file" id="product_video_picker" class="form-control @error('uploaded_video_path') is-invalid @enderror" accept="video/mp4,video/webm,video/quicktime" data-video-file-input>
                </label>
                @error('uploaded_video_path')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

                <div class="product-video-progress mt-3" data-video-progress-wrap @if (! $pendingVideoUrl) hidden @endif>
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="fw-semibold" data-video-status>{{ $pendingVideoUrl ? 'Video uploaded and ready to save.' : '' }}</span>
                        <span class="text-admin-muted" data-video-percent>{{ $pendingVideoUrl ? '100%' : '0%' }}</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pendingVideoUrl ? '100%' : '0%' }};" data-video-progress-bar></div>
                    </div>
                </div>

                <div class="text-danger small mt-2" data-video-error hidden></div>

                <div class="product-video-preview-box mt-3" data-video-preview-wrap @if (! $pendingVideoUrl) hidden @endif>
                    <video src="{{ $pendingVideoUrl }}" controls playsinline preload="metadata" class="product-video-preview-player" data-video-preview-player></video>
                    <button type="button" class="btn btn-sm btn-outline-danger mt-2" data-video-clear-btn>Clear uploaded video</button>
                </div>

                @if ($editing && $product->video_path)
                    <div class="product-existing-image mt-3">
                        <video src="{{ Storage::disk('public')->url($product->video_path) }}" controls playsinline preload="metadata" class="product-video-preview-player"></video>
                        <div class="product-existing-image-controls">
                            <div class="form-check">
                                <input type="checkbox" id="remove_video" name="remove_video" value="1" class="form-check-input" @checked(old('remove_video'))>
                                <label for="remove_video" class="form-check-label small text-danger">Remove existing product video</label>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </aside>
</div>

<div class="product-editor-actions mt-4">
    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-admin-primary"><span aria-hidden="true">✓</span>{{ $submitLabel }}</button>
</div>
