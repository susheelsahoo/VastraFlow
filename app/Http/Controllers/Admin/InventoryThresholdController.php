<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\UpdateInventoryThreshold;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateInventoryThresholdRequest;
use App\Models\Inventory;
use Illuminate\Http\RedirectResponse;

class InventoryThresholdController extends Controller
{
    public function update(
        UpdateInventoryThresholdRequest $request,
        Inventory $inventory,
        UpdateInventoryThreshold $updateInventoryThreshold,
    ): RedirectResponse {
        $updateInventoryThreshold->handle(
            $inventory,
            $request->integer('reorder_level'),
            $request->user(),
            $request,
        );

        return redirect()->route('admin.inventory.adjustments.create', $inventory)
            ->with('success', 'Low-stock threshold updated successfully.');
    }
}
