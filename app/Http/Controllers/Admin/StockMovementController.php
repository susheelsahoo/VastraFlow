<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StockMovement::class);

        $search = $request->string('search')->trim()->toString();
        $storeId = $request->integer('store_id');
        $movementType = StockMovementType::tryFrom($request->string('movement_type')->toString());
        $movements = StockMovement::query()
            ->with([
                'actor:id,name',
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
            ->when($movementType, fn ($query) => $query->where('movement_type', $movementType->value))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.inventory.movements.index', [
            'movements' => $movements,
            'movementTypes' => StockMovementType::cases(),
            'stores' => Store::query()->where('is_active', true)->orderBy('code')->get(['id', 'name']),
        ]);
    }
}
