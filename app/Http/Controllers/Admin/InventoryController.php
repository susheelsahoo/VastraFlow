<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Inventory::class);

        $search = $request->string('search')->trim()->toString();
        $storeId = $request->integer('store_id');
        $stockStatus = $request->string('stock_status')->toString();
        $query = Inventory::query()
            ->whereHas('variant.product', fn (Builder $query): Builder => $query
                ->whereNull('products.deleted_at')
                ->where('products.status', '!=', ProductStatus::PendingReview->value))
            ->with([
                'store:id,code,name',
                'variant:id,product_id,sku,barcode,size,colour',
                'variant.product:id,name,slug',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('variant', function ($query) use ($search): void {
                    $query->whereLike('sku', "%{$search}%")
                        ->orWhereLike('barcode', "%{$search}%")
                        ->orWhereLike('size', "%{$search}%")
                        ->orWhereLike('colour', "%{$search}%")
                        ->orWhereHas('product', fn ($query) => $query
                            ->whereLike('name', "%{$search}%")
                            ->orWhereLike('slug', "%{$search}%"));
                });
            })
            ->when($storeId > 0, fn ($query) => $query->where('store_id', $storeId))
            ->when($stockStatus === 'out', fn ($query) => $query
                ->whereColumn('quantity_on_hand', '<=', 'quantity_reserved'))
            ->when($stockStatus === 'low', fn ($query) => $query
                ->whereColumn('quantity_on_hand', '>', 'quantity_reserved')
                ->whereRaw('(quantity_on_hand - quantity_reserved) <= reorder_level'))
            ->when($stockStatus === 'healthy', fn ($query) => $query
                ->whereRaw('(quantity_on_hand - quantity_reserved) > reorder_level'));

        $inventories = (clone $query)
            ->orderBy('store_id')
            ->orderBy('product_variant_id')
            ->paginate(20)
            ->withQueryString();
        $summary = Inventory::query()
            ->whereHas('variant.product', fn (Builder $query): Builder => $query
                ->whereNull('products.deleted_at')
                ->where('products.status', '!=', ProductStatus::PendingReview->value))
            ->selectRaw('COUNT(*) as inventory_count')
            ->selectRaw('COALESCE(SUM(quantity_on_hand - quantity_reserved), 0) as available_quantity')
            ->selectRaw('SUM(CASE WHEN quantity_on_hand <= quantity_reserved THEN 1 ELSE 0 END) as out_of_stock_count')
            ->selectRaw('SUM(CASE WHEN quantity_on_hand > quantity_reserved AND (quantity_on_hand - quantity_reserved) <= reorder_level THEN 1 ELSE 0 END) as low_stock_count')
            ->first();

        return view('admin.inventory.index', [
            'inventories' => $inventories,
            'stores' => Store::query()->where('is_active', true)->orderBy('code')->get(['id', 'name']),
            'summary' => $summary,
        ]);
    }
}
