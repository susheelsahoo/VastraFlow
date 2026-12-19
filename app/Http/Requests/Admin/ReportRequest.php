<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(UserPermission::ViewReports) ?? false;
    }

    public function rules(): array
    {
        return [
            'report' => ['sometimes', 'string', Rule::in(['sales', 'product-sales', 'cashier-totals', 'current-stock', 'low-stock', 'stock-movements', 'online-orders', 'payments', 'returns-refunds', 'import-reconciliation', 'audit-activity'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'channel' => ['nullable', Rule::in(['pos', 'online'])],
            'status' => ['nullable', 'string', 'max:40'],
            'cashier_id' => ['nullable', 'integer', 'exists:users,id'],
            'actor_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
