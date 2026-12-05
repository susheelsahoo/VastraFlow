<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->route('user')),
            ],
            'password' => ['nullable', 'confirmed', Password::min(12)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'store_id' => ['nullable', 'integer', Rule::exists(Store::class, 'id')->where('is_active', true)],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateStoreAssignment($validator),
            fn (Validator $validator) => $this->protectCurrentAdministrator($validator),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim($this->string('email')->toString()))]);
    }

    private function validateStoreAssignment(Validator $validator): void
    {
        $role = UserRole::tryFrom($this->string('role')->toString());

        if (! $role || $validator->errors()->hasAny(['role', 'store_id'])) {
            return;
        }

        if (! $role->isCashier() && $this->filled('store_id')) {
            $validator->errors()->add('store_id', 'Only cashier accounts may be assigned to a store.');

            return;
        }

        if (! $role->isCashier()) {
            return;
        }

        $store = Store::query()->find($this->integer('store_id'));

        if (! $store || $store->code !== $role->requiredStoreCode()) {
            $validator->errors()->add('store_id', 'The selected store must match the cashier role.');
        }
    }

    private function protectCurrentAdministrator(Validator $validator): void
    {
        $target = $this->route('user');

        if (! $target instanceof User || $target->isNot($this->user())) {
            return;
        }

        if ($this->string('role')->toString() !== $target->role?->value) {
            $validator->errors()->add('role', 'You cannot change your own role.');
        }

        if (! $this->boolean('is_active')) {
            $validator->errors()->add('is_active', 'You cannot deactivate your own account.');
        }
    }
}
