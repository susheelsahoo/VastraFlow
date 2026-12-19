<?php

namespace App\Http\Controllers\Pos;

use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\SaleIndexRequest;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(SaleIndexRequest $request): View
    {
        Gate::authorize('viewAny', Sale::class);

        /** @var User $staffUser */
        $staffUser = $request->user();
        $filters = $request->validated();
        $from = $filters['from'] ?? now()->toDateString();
        $to = $filters['to'] ?? $from;
        $storeId = $staffUser->isCashier()
            ? $staffUser->store_id
            : ($filters['store_id'] ?? null);

        $salesQuery = Sale::query()
            ->where('status', SaleStatus::Completed->value)
            ->whereDate('completed_at', '>=', $from)
            ->whereDate('completed_at', '<=', $to)
            ->when($storeId !== null, fn (Builder $query): Builder => $query->where('store_id', $storeId));
        $totalsQuery = clone $salesQuery;

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $salesQuery->where(function (Builder $query) use ($search): void {
                $query->where('sale_number', 'like', '%'.$search.'%')
                    ->orWhereHas('cashier', fn (Builder $cashierQuery): Builder => $cashierQuery->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('items', fn (Builder $itemQuery): Builder => $itemQuery
                        ->where('product_name', 'like', '%'.$search.'%')
                        ->orWhere('sku', 'like', '%'.$search.'%')
                        ->orWhere('barcode', 'like', '%'.$search.'%'));
            });
        }

        $cashierTotals = (clone $totalsQuery)
            ->select('cashier_id')
            ->selectRaw('COUNT(*) AS sales_count, SUM(total) AS sales_total')
            ->with('cashier:id,name')
            ->groupBy('cashier_id')
            ->orderBy('cashier_id')
            ->get();
        $totalSales = (clone $salesQuery)->count();
        $totalAmount = (clone $salesQuery)->sum('total');
        $sales = (clone $salesQuery)
            ->with(['store:id,name', 'cashier:id,name', 'payments:id,sale_id,payment_method,status'])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
        $stores = $staffUser->isAdmin()
            ? Store::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('pos.sales.index', [
            'sales' => $sales,
            'staffUser' => $staffUser,
            'storeLabel' => $staffUser->isCashier()
                ? $staffUser->store?->name
                : ($stores->firstWhere('id', $storeId)?->name ?? 'All stores'),
            'cashierTotals' => $cashierTotals,
            'filters' => [
                ...$filters,
                'from' => $from,
                'to' => $to,
            ],
            'stores' => $stores,
            'selectedStoreId' => $storeId,
            'totalSales' => $totalSales,
            'totalAmount' => $totalAmount,
        ]);
    }

    public function show(Request $request, Sale $sale): View
    {
        Gate::authorize('view', $sale);
        $sale->load(['store', 'cashier', 'items', 'payments']);

        return view('pos.sales.show', [
            'sale' => $sale,
            'staffUser' => $request->user(),
            'storeLabel' => $sale->store->name,
        ]);
    }

    public function receipt(Request $request, Sale $sale): View
    {
        Gate::authorize('view', $sale);
        $sale->load(['store', 'cashier', 'items', 'payments']);

        return view('pos.sales.receipt', [
            'sale' => $sale,
            'staffUser' => $request->user(),
            'storeLabel' => $sale->store->name,
        ]);
    }
}
