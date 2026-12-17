<?php

namespace App\Http\Requests\Admin;

use App\Models\Store;
use App\Models\WebsiteSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateWebsiteSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', new WebsiteSetting) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['sometimes', 'boolean'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['required', Rule::in(['India'])],
            'currency' => ['required', Rule::in(['INR'])],
            'timezone' => ['required', Rule::in(['Asia/Kolkata'])],
            'date_format' => ['required', Rule::in(['d M Y', 'd/m/Y'])],
            'default_low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
            'prices_include_gst' => ['required', 'accepted'],
            'default_order_status' => ['required', Rule::in([WebsiteSetting::DEFAULT_ORDER_STATUS])],
            'reserve_stock_on_order' => ['required', 'accepted'],
            'deduct_stock_on_fulfilment' => ['required', 'accepted'],
            'release_stock_on_cancellation' => ['required', 'accepted'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'stores' => ['required', 'array', 'size:2'],
            'stores.*.id' => ['required', 'integer', 'distinct', Rule::exists(Store::class, 'id')],
            'stores.*.name' => ['required', 'string', 'max:255'],
            'stores.*.email' => ['nullable', 'string', 'email', 'max:255'],
            'stores.*.phone' => ['nullable', 'string', 'max:30'],
            'stores.*.address_line_1' => ['nullable', 'string', 'max:255'],
            'stores.*.address_line_2' => ['nullable', 'string', 'max:255'],
            'stores.*.city' => ['nullable', 'string', 'max:120'],
            'stores.*.state' => ['nullable', 'string', 'max:120'],
            'stores.*.postal_code' => ['nullable', 'string', 'max:20'],
            'stores.*.receipt_header' => ['nullable', 'string', 'max:500'],
            'stores.*.receipt_footer' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['stores', 'stores.*.id'])) {
                return;
            }

            $protectedStoreIds = Store::query()
                ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all();
            $submittedStoreIds = collect($this->input('stores'))
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all();

            if (count($protectedStoreIds) !== 2 || $submittedStoreIds !== $protectedStoreIds) {
                $validator->errors()->add('stores', 'Settings must include the protected Store 1 and Store 2 records.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $stores = collect($this->input('stores', []))->map(function ($store): array {
            $store = is_array($store) ? $store : [];
            if (isset($store['email'])) {
                $email = trim((string) $store['email']);
                $store['email'] = $email === '' ? null : mb_strtolower($email);
            }

            return $store;
        })->values()->all();

        $contactEmail = trim($this->string('contact_email')->toString());
        $this->merge([
            'contact_email' => $contactEmail === '' ? null : mb_strtolower($contactEmail),
            'stores' => $stores,
        ]);
    }
}
