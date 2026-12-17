@php($coupon = $coupon ?? null)

<div class="admin-card card">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="code" class="form-label fw-semibold">Coupon code</label>
                <input type="text" id="code" name="code" value="{{ old('code', $coupon->code ?? '') }}" class="form-control @error('code') is-invalid @enderror" maxlength="50" required>
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="name" class="form-label fw-semibold">Internal name</label>
                <input type="text" id="name" name="name" value="{{ old('name', $coupon->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" maxlength="150" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-4">
                <label for="discount_type" class="form-label fw-semibold">Discount type</label>
                <select id="discount_type" name="discount_type" class="form-select @error('discount_type') is-invalid @enderror" required>
                    <option value="percentage" @selected(old('discount_type', $coupon->discount_type ?? 'percentage') === 'percentage')>Percentage</option>
                    <option value="fixed" @selected(old('discount_type', $coupon->discount_type ?? '') === 'fixed')>Fixed amount</option>
                </select>
                @error('discount_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-4">
                <label for="discount_value" class="form-label fw-semibold">Discount value</label>
                <input type="number" id="discount_value" name="discount_value" value="{{ old('discount_value', $coupon->discount_value ?? '') }}" class="form-control @error('discount_value') is-invalid @enderror" min="0.01" step="0.01" required>
                @error('discount_value')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-4">
                <label for="minimum_order_amount" class="form-label fw-semibold">Minimum order (optional)</label>
                <input type="number" id="minimum_order_amount" name="minimum_order_amount" value="{{ old('minimum_order_amount', $coupon->minimum_order_amount ?? '') }}" class="form-control @error('minimum_order_amount') is-invalid @enderror" min="0" step="0.01">
                @error('minimum_order_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-4">
                <label for="maximum_discount_amount" class="form-label fw-semibold">Maximum discount (optional)</label>
                <input type="number" id="maximum_discount_amount" name="maximum_discount_amount" value="{{ old('maximum_discount_amount', $coupon->maximum_discount_amount ?? '') }}" class="form-control @error('maximum_discount_amount') is-invalid @enderror" min="0.01" step="0.01">
                @error('maximum_discount_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-4">
                <label for="usage_limit" class="form-label fw-semibold">Total uses (optional)</label>
                <input type="number" id="usage_limit" name="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit ?? '') }}" class="form-control @error('usage_limit') is-invalid @enderror" min="1">
                @error('usage_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-4">
                <label for="per_customer_limit" class="form-label fw-semibold">Uses per customer (optional)</label>
                <input type="number" id="per_customer_limit" name="per_customer_limit" value="{{ old('per_customer_limit', $coupon->per_customer_limit ?? '') }}" class="form-control @error('per_customer_limit') is-invalid @enderror" min="1">
                @error('per_customer_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="starts_at" class="form-label fw-semibold">Starts at (optional)</label>
                <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', isset($coupon?->starts_at) ? $coupon->starts_at->format('Y-m-d\TH:i') : '') }}" class="form-control @error('starts_at') is-invalid @enderror">
                @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="ends_at" class="form-label fw-semibold">Ends at (optional)</label>
                <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', isset($coupon?->ends_at) ? $coupon->ends_at->format('Y-m-d\TH:i') : '') }}" class="form-control @error('ends_at') is-invalid @enderror">
                @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <input type="hidden" name="is_active" value="0">
                <div class="form-check form-switch">
                    <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input" @checked((bool) old('is_active', $coupon->is_active ?? true))>
                    <label for="is_active" class="form-check-label fw-semibold">Coupon active</label>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-admin-primary">{{ $submitLabel }}</button>
    </div>
</div>
