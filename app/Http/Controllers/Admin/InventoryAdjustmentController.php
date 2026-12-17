<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\AdjustInventory;
use App\Enums\InventoryAdjustmentType;
use App\Enums\ProductStatus;
use App\Enums\StockAdjustmentDirection;
use App\Enums\StockAdjustmentReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustInventoryRequest;
use App\Models\Inventory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class InventoryAdjustmentController extends Controller
{
    public function create(Inventory $inventory): View
    {
        Gate::authorize('adjust', $inventory);
        $inventory->load(['store:id,code,name', 'variant.product:id,name,slug']);
        abort_if($inventory->variant->product->trashed(), 404);
        abort_if($inventory->variant->product->status === ProductStatus::PendingReview, 404);

        return view('admin.inventory.adjust', [
            'inventory' => $inventory,
            'adjustmentTypes' => InventoryAdjustmentType::cases(),
            'directions' => StockAdjustmentDirection::cases(),
            'reasons' => StockAdjustmentReason::cases(),
        ]);
    }

    public function store(
        AdjustInventoryRequest $request,
        Inventory $inventory,
        AdjustInventory $adjustInventory,
    ): RedirectResponse {
        $adjustInventory->handle($inventory, $request->validated(), $request->user(), $request);

        return redirect()->route('admin.inventory.adjustments.create', $inventory)
            ->with('success', 'Inventory adjusted successfully.');
    }
}
