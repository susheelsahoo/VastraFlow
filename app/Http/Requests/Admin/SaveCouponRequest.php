<?php

namespace App\Http\Requests\Admin;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        $coupon = $this->route('coupon');

        return $coupon
            ? ($this->user()?->can('update', $coupon) ?? false)
            : ($this->user()?->can('create', Coupon::class) ?? false);
    }

    public function rules(): array
    {
        $coupon = $this->route('coupon');

        return [
            'code' => ['required', 'string', 'max:50', 'alpha_dash:ascii', Rule::unique(Coupon::class, 'code')->ignore($coupon)],
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'gt:0', $this->input('discount_type') === 'percentage' ? 'lte:100' : 'max:99999999.99'],
            'minimum_order_amount' => ['nullable', 'numeric', 'gte:0', 'max:99999999.99'],
            'maximum_discount_amount' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_customer_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
    }
}
