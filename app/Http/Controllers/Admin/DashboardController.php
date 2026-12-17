<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $canViewCatalogue = Gate::allows('viewAny', Product::class);
        $canViewInventory = Gate::allows('viewAny', Inventory::class);
        $canViewCustomers = Gate::allows('viewAny', Customer::class);
        $canManageStaff = Gate::allows('viewAny', User::class);

        $catalogueSummary = $canViewCatalogue ? [
            'products' => Product::query()->count(),
            'published' => Product::query()->where('status', ProductStatus::Published)->count(),
            'variants' => ProductVariant::query()->where('is_active', true)->count(),
            'categories' => Category::query()->where('is_active', true)->count(),
        ] : null;

        $inventorySummary = $canViewInventory
            ? Inventory::query()
                ->whereHas('variant.product', fn (Builder $query): Builder => $query->whereNull('products.deleted_at'))
                ->selectRaw('COALESCE(SUM(quantity_on_hand), 0) as on_hand')
                ->selectRaw('COALESCE(SUM(quantity_reserved), 0) as reserved')
                ->selectRaw('COALESCE(SUM(CASE WHEN quantity_on_hand > quantity_reserved THEN quantity_on_hand - quantity_reserved ELSE 0 END), 0) as available')
                ->selectRaw('COALESCE(SUM(CASE WHEN quantity_on_hand <= quantity_reserved THEN 1 ELSE 0 END), 0) as out_of_stock')
                ->selectRaw('COALESCE(SUM(CASE WHEN quantity_on_hand > quantity_reserved AND quantity_on_hand - quantity_reserved <= reorder_level THEN 1 ELSE 0 END), 0) as low_stock')
                ->first()
            : null;

        $storeSummaries = $canViewInventory
            ? Store::query()
                ->whereIn('stores.code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
                ->leftJoin('inventories', 'stores.id', '=', 'inventories.store_id')
                ->select(['stores.id', 'stores.code', 'stores.name'])
                ->selectRaw('COALESCE(SUM(inventories.quantity_on_hand), 0) as on_hand')
                ->selectRaw('COALESCE(SUM(inventories.quantity_reserved), 0) as reserved')
                ->selectRaw('COALESCE(SUM(CASE WHEN inventories.quantity_on_hand > inventories.quantity_reserved THEN inventories.quantity_on_hand - inventories.quantity_reserved ELSE 0 END), 0) as available')
                ->groupBy('stores.id', 'stores.code', 'stores.name')
                ->orderBy('stores.code')
                ->get()
            : collect();

        $lowStockItems = $canViewInventory
            ? Inventory::query()
                ->whereHas('variant.product', fn (Builder $query): Builder => $query->whereNull('products.deleted_at'))
                ->with([
                    'store:id,code,name',
                    'variant:id,product_id,sku,size,colour',
                    'variant.product:id,name',
                ])
                ->whereRaw('(quantity_on_hand - quantity_reserved) <= reorder_level')
                ->orderByRaw('(quantity_on_hand - quantity_reserved)')
                ->limit(8)
                ->get()
            : collect();

        $recentMovements = $canViewInventory
            ? StockMovement::query()
                ->with([
                    'actor:id,name',
                    'store:id,code,name',
                    'variant:id,product_id,sku',
                    'variant.product:id,name',
                ])
                ->latest('occurred_at')
                ->limit(8)
                ->get()
            : collect();

        $recentProducts = $canViewCatalogue
            ? Product::query()
                ->with('category:id,name')
                ->withCount('variants')
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        $recentAuditLogs = request()->user()->isAdmin()
            ? AuditLog::query()->with('actor:id,name')->latest()->limit(6)->get()
            : collect();

        return view('admin.dashboard', [
            'canManageStaff' => $canManageStaff,
            'canViewCatalogue' => $canViewCatalogue,
            'canViewCustomers' => $canViewCustomers,
            'canViewInventory' => $canViewInventory,
            'catalogueSummary' => $catalogueSummary,
            'customerCount' => $canViewCustomers ? Customer::query()->count() : null,
            'inventorySummary' => $inventorySummary,
            'lowStockItems' => $lowStockItems,
            'recentAuditLogs' => $recentAuditLogs,
            'recentMovements' => $recentMovements,
            'recentProducts' => $recentProducts,
            'staffCount' => $canManageStaff ? User::query()->where('is_active', true)->count() : null,
            'storeSummaries' => $storeSummaries,
        ]);
    }
}
