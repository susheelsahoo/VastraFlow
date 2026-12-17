<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesCustomerData
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    protected function customerRules(?Customer $customer = null): array
    {
        $addressIdRules = $customer
            ? [
                'nullable',
                'integer',
                'distinct',
                Rule::exists(CustomerAddress::class, 'id')
                    ->where(fn (Builder $query): Builder => $query->where('customer_id', $customer->getKey())),
            ]
            : ['prohibited'];

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(Customer::class)->ignore($customer)],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['required', 'boolean'],
            'addresses' => ['sometimes', 'array', 'max:10'],
            'addresses.*' => ['array:id,label,recipient_name,phone,address_line_1,address_line_2,city,state,postal_code,country,is_default_billing,is_default_shipping'],
            'addresses.*.id' => $addressIdRules,
            'addresses.*.label' => ['nullable', 'string', 'max:60'],
            'addresses.*.recipient_name' => ['required', 'string', 'max:200'],
            'addresses.*.phone' => ['nullable', 'string', 'max:30'],
            'addresses.*.address_line_1' => ['required', 'string', 'max:255'],
            'addresses.*.address_line_2' => ['nullable', 'string', 'max:255'],
            'addresses.*.city' => ['required', 'string', 'max:120'],
            'addresses.*.state' => ['required', 'string', 'max:120'],
            'addresses.*.postal_code' => ['required', 'string', 'max:20'],
            'addresses.*.country' => ['required', 'string', 'max:120'],
            'addresses.*.is_default_billing' => ['required', 'boolean'],
            'addresses.*.is_default_shipping' => ['required', 'boolean'],
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->validateCustomerData($validator)];
    }

    protected function prepareForValidation(): void
    {
        $email = mb_strtolower(trim((string) $this->input('email', '')));
        $phone = trim((string) $this->input('phone', ''));
        $addresses = $this->input('addresses');

        if (is_array($addresses)) {
            foreach ($addresses as $index => $address) {
                if (! is_array($address)) {
                    continue;
                }

                foreach (['label', 'recipient_name', 'phone', 'address_line_1', 'address_line_2', 'city', 'state', 'postal_code', 'country'] as $field) {
                    if (array_key_exists($field, $address)) {
                        $addresses[$index][$field] = trim((string) $address[$field]);
                    }
                }

                $addresses[$index]['is_default_billing'] = filter_var($address['is_default_billing'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $addresses[$index]['is_default_shipping'] = filter_var($address['is_default_shipping'] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
        }

        $this->merge([
            'first_name' => trim((string) $this->input('first_name', '')),
            'last_name' => trim((string) $this->input('last_name', '')),
            'email' => $email === '' ? null : $email,
            'phone' => $phone === '' ? null : $phone,
            'is_active' => $this->boolean('is_active'),
            ...is_array($addresses) ? ['addresses' => $addresses] : [],
        ]);
    }

    private function validateCustomerData(Validator $validator): void
    {
        if (! $this->filled('email') && ! $this->filled('phone')) {
            $validator->errors()->add('email', 'Provide at least an email address or phone number.');
            $validator->errors()->add('phone', 'Provide at least an email address or phone number.');
        }

        $addresses = collect($this->input('addresses', []));

        if ($addresses->where('is_default_billing', true)->count() > 1) {
            $validator->errors()->add('addresses', 'Only one address may be the default billing address.');
        }

        if ($addresses->where('is_default_shipping', true)->count() > 1) {
            $validator->errors()->add('addresses', 'Only one address may be the default shipping address.');
        }
    }
}
