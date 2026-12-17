@php($editing = isset($staffUser))

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="admin-card card">
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label fw-semibold">Full name</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name', $staffUser->name ?? '') }}"
                            class="form-control @error('name') is-invalid @enderror"
                            maxlength="255"
                            required
                        >
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label fw-semibold">Email address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $staffUser->email ?? '') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            maxlength="255"
                            required
                        >
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label fw-semibold">
                            Password @if ($editing)<span class="text-admin-muted fw-normal">(leave blank to keep)</span>@endif
                        </label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            autocomplete="new-password"
                            @required(! $editing)
                        >
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label fw-semibold">Confirm password</label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control"
                            autocomplete="new-password"
                            @required(! $editing)
                        >
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="role" class="form-label fw-semibold">Role</label>
                        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                            <option value="">Select a role</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected(old('role', $staffUser->role?->value ?? '') === $role->value)>
                                    {{ $role->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="store_id" class="form-label fw-semibold">Cashier store</label>
                        <select id="store_id" name="store_id" class="form-select @error('store_id') is-invalid @enderror">
                            <option value="">No store assignment</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" @selected((string) old('store_id', $staffUser->store_id ?? '') === (string) $store->id)>
                                    {{ $store->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('store_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Required for cashiers and must match the selected cashier role.</div>
                    </div>

                    <div class="col-12">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch">
                            <input
                                type="checkbox"
                                id="is_active"
                                name="is_active"
                                value="1"
                                class="form-check-input @error('is_active') is-invalid @enderror"
                                @checked((bool) old('is_active', $staffUser->is_active ?? true))
                            >
                            <label for="is_active" class="form-check-label fw-semibold">Account active</label>
                            @error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-admin-primary">{{ $submitLabel }}</button>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <aside class="admin-card card">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold">Permission policy</h2>
                <p class="small text-admin-muted">Permissions are fixed by role to preserve least privilege.</p>
                <ul class="small mb-0 ps-3">
                    <li>Administrator: all modules and user/settings management.</li>
                    <li>Inventory Manager: catalogue, stock, imports, and inventory reports.</li>
                    <li>Cashiers: POS and sales for their assigned store only.</li>
                    <li>Discount, cancellation, return, and refund access remains restricted until business rules are approved.</li>
                </ul>
            </div>
        </aside>
    </div>
</div>
