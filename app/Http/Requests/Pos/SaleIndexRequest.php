<?php

namespace App\Http\Requests\Pos;

use App\Enums\UserPermission;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SaleIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(UserPermission::ViewSales) ?? false;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'store_id' => $this->user()?->isAdmin()
                ? ['nullable', 'integer', 'exists:stores,id']
                : ['prohibited'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['from', 'to'])) {
                return;
            }

            $from = $this->input('from');
            $to = $this->input('to');
            if (is_string($from) && is_string($to) && $to < $from) {
                $validator->errors()->add('to', 'The end date must be the same as or later than the start date.');
            }
        }];
    }
}
