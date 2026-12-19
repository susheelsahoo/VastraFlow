<?php

namespace App\Http\Requests\Pos;

use App\Enums\UserPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinalizePosSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(UserPermission::UsePointOfSale) ?? false;
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'store_id' => $this->user()?->isAdmin()
                ? ['required', 'integer', 'exists:stores,id']
                : ['prohibited'],
            'payment_method' => ['required', Rule::in(['cash', 'card', 'upi'])],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'between:1,100'],
            'discount_type' => $this->user()?->hasPermission(UserPermission::ApplyDiscounts)
                ? ['nullable', Rule::in(['fixed', 'percentage'])]
                : ['prohibited'],
            'discount_value' => $this->user()?->hasPermission(UserPermission::ApplyDiscounts)
                ? ['nullable', 'numeric', 'between:0,999999999.99']
                : ['prohibited'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');
        if (is_string($items)) {
            $decodedItems = json_decode($items, true);
            $items = is_array($decodedItems) ? $decodedItems : null;
        }

        $this->merge(['items' => $items]);
    }
}
