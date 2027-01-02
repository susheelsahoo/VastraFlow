<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['nullable', 'required_without:phone', 'email', 'max:254'],
            'phone' => ['nullable', 'required_without:email', 'string', 'min:8', 'max:30', 'regex:/^[+\d\s().-]+$/'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:20'],
            'delivery_method' => ['required', 'in:prepaid,cod'],
            'promo_code' => ['nullable', 'string', 'max:50'],
            'idempotency_key' => ['nullable', 'string', 'min:16', 'max:160', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'save_address' => ['sometimes', 'boolean'],
            'cart' => ['required', 'array', 'min:1', 'max:30'],
            'cart.*.id' => ['required', 'integer', 'min:1'],
            'cart.*.qty' => ['required', 'integer', 'between:1,20'],
            'cart.*.variant' => ['nullable', 'string', 'max:180'],
            'cart.*.variant_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $cart = json_decode((string) $this->input('cart'), true);
        $email = $this->input('email');
        $phone = $this->input('phone');
        $idempotencyKey = $this->input('idempotency_key');
        $promoCode = $this->input('promo_code');

        $this->merge([
            'cart' => is_array($cart) ? $cart : null,
            'email' => is_string($email) && trim($email) !== '' ? trim($email) : null,
            'phone' => is_string($phone) && trim($phone) !== '' ? trim($phone) : null,
            'idempotency_key' => is_string($idempotencyKey) && trim($idempotencyKey) !== ''
                ? trim($idempotencyKey)
                : null,
            'promo_code' => is_string($promoCode) && trim($promoCode) !== ''
                ? strtoupper(trim($promoCode))
                : null,
        ]);
    }
}
