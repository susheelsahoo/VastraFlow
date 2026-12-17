<?php

namespace App\Http\Requests\Customer;

use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveCustomerAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->user('customer');

        if (! $customer instanceof Customer || ! $customer->canAuthenticate()) {
            return false;
        }

        $address = $this->route('address');
        if ($address instanceof CustomerAddress && $address->customer_id !== $customer->getKey()) {
            abort(404);
        }

        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:60'],
            'recipient_name' => ['required', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:120'],
            'is_default_billing' => ['required', 'boolean'],
            'is_default_shipping' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $country = trim((string) $this->input('country', ''));

        $this->merge([
            'label' => $this->nullableTrimmed('label'),
            'recipient_name' => trim((string) $this->input('recipient_name', '')),
            'phone' => $this->nullableTrimmed('phone'),
            'address_line_1' => trim((string) $this->input('address_line_1', '')),
            'address_line_2' => $this->nullableTrimmed('address_line_2'),
            'city' => trim((string) $this->input('city', '')),
            'state' => trim((string) $this->input('state', '')),
            'postal_code' => trim((string) $this->input('postal_code', '')),
            'country' => $country === '' ? 'India' : $country,
            'is_default_billing' => $this->boolean('is_default_billing'),
            'is_default_shipping' => $this->boolean('is_default_shipping'),
        ]);
    }

    private function nullableTrimmed(string $key): ?string
    {
        $value = trim((string) $this->input($key, ''));

        return $value === '' ? null : $value;
    }
}
