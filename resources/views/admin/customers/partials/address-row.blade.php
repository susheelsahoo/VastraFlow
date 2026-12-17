@php($prefix = "addresses.$index")

<fieldset class="border rounded-3 p-3" data-address-row>
    @if ($persisted)
        <input type="hidden" name="addresses[{{ $index }}][id]" value="{{ $address['id'] }}">
    @endif

    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
        <legend class="h6 fw-bold mb-0">Address</legend>
        @if (! $persisted)
            <button type="button" class="btn btn-sm btn-outline-danger" data-remove-address>Remove</button>
        @else
            <span class="small text-admin-muted">Retained record #{{ $address['id'] }}</span>
        @endif
    </div>

    <div class="row g-3">
        <div class="col-12 col-md-4">
            <label for="address_{{ $index }}_label" class="form-label fw-semibold">Label</label>
            <input type="text" id="address_{{ $index }}_label" name="addresses[{{ $index }}][label]" value="{{ $address['label'] ?? '' }}" class="form-control @error("$prefix.label") is-invalid @enderror" maxlength="60" placeholder="Home or Office">
            @error("$prefix.label")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="address_{{ $index }}_recipient_name" class="form-label fw-semibold">Recipient name</label>
            <input type="text" id="address_{{ $index }}_recipient_name" name="addresses[{{ $index }}][recipient_name]" value="{{ $address['recipient_name'] ?? '' }}" class="form-control @error("$prefix.recipient_name") is-invalid @enderror" maxlength="200" required>
            @error("$prefix.recipient_name")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="address_{{ $index }}_phone" class="form-label fw-semibold">Phone</label>
            <input type="tel" id="address_{{ $index }}_phone" name="addresses[{{ $index }}][phone]" value="{{ $address['phone'] ?? '' }}" class="form-control @error("$prefix.phone") is-invalid @enderror" maxlength="30">
            @error("$prefix.phone")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="address_{{ $index }}_line_1" class="form-label fw-semibold">Address line 1</label>
            <input type="text" id="address_{{ $index }}_line_1" name="addresses[{{ $index }}][address_line_1]" value="{{ $address['address_line_1'] ?? '' }}" class="form-control @error("$prefix.address_line_1") is-invalid @enderror" maxlength="255" required>
            @error("$prefix.address_line_1")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="address_{{ $index }}_line_2" class="form-label fw-semibold">Address line 2</label>
            <input type="text" id="address_{{ $index }}_line_2" name="addresses[{{ $index }}][address_line_2]" value="{{ $address['address_line_2'] ?? '' }}" class="form-control @error("$prefix.address_line_2") is-invalid @enderror" maxlength="255">
            @error("$prefix.address_line_2")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="address_{{ $index }}_city" class="form-label fw-semibold">City</label>
            <input type="text" id="address_{{ $index }}_city" name="addresses[{{ $index }}][city]" value="{{ $address['city'] ?? '' }}" class="form-control @error("$prefix.city") is-invalid @enderror" maxlength="120" required>
            @error("$prefix.city")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="address_{{ $index }}_state" class="form-label fw-semibold">State</label>
            <input type="text" id="address_{{ $index }}_state" name="addresses[{{ $index }}][state]" value="{{ $address['state'] ?? '' }}" class="form-control @error("$prefix.state") is-invalid @enderror" maxlength="120" required>
            @error("$prefix.state")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="address_{{ $index }}_postal_code" class="form-label fw-semibold">Postal code</label>
            <input type="text" id="address_{{ $index }}_postal_code" name="addresses[{{ $index }}][postal_code]" value="{{ $address['postal_code'] ?? '' }}" class="form-control @error("$prefix.postal_code") is-invalid @enderror" maxlength="20" required>
            @error("$prefix.postal_code")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="address_{{ $index }}_country" class="form-label fw-semibold">Country</label>
            <input type="text" id="address_{{ $index }}_country" name="addresses[{{ $index }}][country]" value="{{ $address['country'] ?? 'India' }}" class="form-control @error("$prefix.country") is-invalid @enderror" maxlength="120" required>
            @error("$prefix.country")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 d-flex flex-wrap gap-4">
            <input type="hidden" name="addresses[{{ $index }}][is_default_billing]" value="0">
            <div class="form-check">
                <input type="checkbox" id="address_{{ $index }}_default_billing" name="addresses[{{ $index }}][is_default_billing]" value="1" class="form-check-input" @checked((bool) ($address['is_default_billing'] ?? false))>
                <label for="address_{{ $index }}_default_billing" class="form-check-label">Default billing</label>
            </div>
            <input type="hidden" name="addresses[{{ $index }}][is_default_shipping]" value="0">
            <div class="form-check">
                <input type="checkbox" id="address_{{ $index }}_default_shipping" name="addresses[{{ $index }}][is_default_shipping]" value="1" class="form-check-input" @checked((bool) ($address['is_default_shipping'] ?? false))>
                <label for="address_{{ $index }}_default_shipping" class="form-check-label">Default shipping</label>
            </div>
        </div>
    </div>
</fieldset>
