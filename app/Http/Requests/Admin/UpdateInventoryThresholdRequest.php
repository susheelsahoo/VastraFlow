<?php

namespace App\Http\Requests\Admin;

use App\Models\Inventory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInventoryThresholdRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $inventory = $this->route('inventory');

        return $inventory instanceof Inventory
            && ($this->user()?->can('update', $inventory) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
