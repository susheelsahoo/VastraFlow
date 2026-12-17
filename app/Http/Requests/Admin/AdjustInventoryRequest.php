<?php

namespace App\Http\Requests\Admin;

use App\Enums\InventoryAdjustmentType;
use App\Enums\StockAdjustmentDirection;
use App\Enums\StockAdjustmentReason;
use App\Models\Inventory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AdjustInventoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $inventory = $this->route('inventory');

        return $inventory instanceof Inventory
            && ($this->user()?->can('adjust', $inventory) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'adjustment_type' => ['required', Rule::enum(InventoryAdjustmentType::class)],
            'direction' => ['required', Rule::enum(StockAdjustmentDirection::class)],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason_code' => ['required', Rule::enum(StockAdjustmentReason::class)],
            'note' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['adjustment_type', 'direction', 'reason_code'])) {
                return;
            }

            $type = InventoryAdjustmentType::from($this->string('adjustment_type')->toString());
            $direction = StockAdjustmentDirection::from($this->string('direction')->toString());
            $reason = StockAdjustmentReason::from($this->string('reason_code')->toString());

            if ($type === InventoryAdjustmentType::Damage
                && ($direction !== StockAdjustmentDirection::Remove || $reason !== StockAdjustmentReason::Damaged)) {
                $validator->errors()->add('adjustment_type', 'Damaged stock must decrease quantity with the damaged-stock reason.');
            }

            if ($type === InventoryAdjustmentType::Correction && $reason === StockAdjustmentReason::Damaged) {
                $validator->errors()->add('reason_code', 'Use the damaged-stock adjustment type for damaged items.');
            }
        }];
    }
}
