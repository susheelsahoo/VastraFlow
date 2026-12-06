<div class="catalogue-variant-row border rounded p-3" data-variant-row>
    @if (! empty($variant['id']))
        <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $variant['id'] }}">
    @endif

    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-3">
            <label for="variant_size_{{ $index }}" class="form-label fw-semibold">Size</label>
            <input
                type="text"
                id="variant_size_{{ $index }}"
                name="variants[{{ $index }}][size]"
                value="{{ $variant['size'] ?? '' }}"
                class="form-control @error('variants.'.$index.'.size') is-invalid @enderror"
                maxlength="50"
                placeholder="Example: S, M, L"
                required
            >
            @error('variants.'.$index.'.size')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="variant_colour_{{ $index }}" class="form-label fw-semibold">Colour</label>
            <input
                type="text"
                id="variant_colour_{{ $index }}"
                name="variants[{{ $index }}][colour]"
                value="{{ $variant['colour'] ?? '' }}"
                class="form-control @error('variants.'.$index.'.colour') is-invalid @enderror"
                maxlength="80"
                placeholder="Example: Red"
                required
            >
            @error('variants.'.$index.'.colour')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        @foreach ($stores as $store)
            <div class="col-12 col-sm-6 col-md">
                <label for="variant_quantity_{{ $index }}_{{ $store->id }}" class="form-label fw-semibold">{{ $store->name }} quantity</label>
                <input
                    type="number"
                    id="variant_quantity_{{ $index }}_{{ $store->id }}"
                    name="variants[{{ $index }}][quantities][{{ $store->id }}]"
                    value="{{ $variant['quantities'][$store->id] ?? 0 }}"
                    class="form-control @error('variants.'.$index.'.quantities.'.$store->id) is-invalid @enderror"
                    min="0"
                    max="1000000"
                    required
                >
                @error('variants.'.$index.'.quantities.'.$store->id)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endforeach
        <div class="col-12 col-md-auto">
            @if (empty($variant['id']))
                <button type="button" class="btn btn-outline-danger" data-remove-variant>Remove</button>
            @else
                <span class="badge text-bg-secondary mb-2">Existing</span>
            @endif
        </div>
    </div>
    @error('variants.'.$index.'.quantities')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
</div>
