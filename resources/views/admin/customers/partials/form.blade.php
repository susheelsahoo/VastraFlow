@php
    $editing = isset($customer);
    $addressRows = old(
        'addresses',
        $editing
            ? $customer->addresses->map(fn ($address) => $address->only([
                'id', 'label', 'recipient_name', 'phone', 'address_line_1', 'address_line_2',
                'city', 'state', 'postal_code', 'country', 'is_default_billing', 'is_default_shipping',
            ]))->all()
            : [],
    );
@endphp

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="admin-card card mb-4">
            <div class="card-header bg-white p-4 pb-0 border-0">
                <h2 class="h5 fw-bold mb-1">Profile</h2>
                <p class="small text-admin-muted mb-0">At least one contact method is required.</p>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="first_name" class="form-label fw-semibold">First name</label>
                        <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $customer->first_name ?? '') }}" class="form-control @error('first_name') is-invalid @enderror" maxlength="100" required>
                        @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="last_name" class="form-label fw-semibold">Last name</label>
                        <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $customer->last_name ?? '') }}" class="form-control @error('last_name') is-invalid @enderror" maxlength="100" required>
                        @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label fw-semibold">Email address</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $customer->email ?? '') }}" class="form-control @error('email') is-invalid @enderror" maxlength="255">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phone" class="form-label fw-semibold">Phone number</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" class="form-control @error('phone') is-invalid @enderror" maxlength="30">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch">
                            <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input @error('is_active') is-invalid @enderror" @checked((bool) old('is_active', $customer->is_active ?? true))>
                            <label for="is_active" class="form-check-label fw-semibold">Customer active</label>
                            @error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-card card">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-3 p-4">
                <div>
                    <h2 class="h5 fw-bold mb-1">Addresses</h2>
                    <p class="small text-admin-muted mb-0">Add up to 10 billing or shipping addresses.</p>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-add-address>Add address</button>
            </div>
            <div class="card-body p-4">
                @error('addresses')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                <div class="d-grid gap-3" data-address-list data-next-index="{{ count($addressRows) }}">
                    @foreach ($addressRows as $index => $address)
                        @include('admin.customers.partials.address-row', [
                            'address' => $address,
                            'index' => $index,
                            'persisted' => filled($address['id'] ?? null),
                        ])
                    @endforeach
                </div>
                <p class="small text-admin-muted mb-0 mt-3" data-address-empty @if (count($addressRows) > 0) hidden @endif>
                    No address has been added. You can add one now or later.
                </p>
                <template data-address-template>
                    @include('admin.customers.partials.address-row', ['address' => [], 'index' => '__INDEX__', 'persisted' => false])
                </template>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
                <a href="{{ $editing ? route('admin.customers.show', $customer) : route('admin.customers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-admin-primary">{{ $submitLabel }}</button>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <aside class="admin-card card">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold">Data protection</h2>
                <ul class="small mb-0 ps-3">
                    <li>Customer records are available to administrators only.</li>
                    <li>Raw contact and address values are excluded from audit payloads.</li>
                    <li>Stored customers and addresses cannot be deleted until the retention policy is approved.</li>
                    <li>Disabling a profile preserves its history without allowing future customer access.</li>
                </ul>
            </div>
        </aside>
    </div>
</div>
