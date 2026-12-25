<?php

namespace App\Http\Controllers\Pos;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PosRegisterController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $staffUser */
        $staffUser = $request->user();
        $staffUser->loadMissing('store:id,name,code');
        $stores = $staffUser->isAdmin()
            ? Store::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();
        $storeId = $staffUser->isCashier()
            ? $staffUser->store_id
            : (int) $request->query('store_id', $stores->first()?->id);
        $store = Store::query()->where('is_active', true)->findOrFail($storeId);
        abort_unless($staffUser->canAccessStore($store), 403);
        $products = Product::query()
            ->where('status', ProductStatus::Published)
            ->whereHas('variants', fn (Builder $query): Builder => $query->where('is_active', true))
            ->with([
                'images',
                'variants' => function (HasMany $variants) use ($storeId): void {
                    $variants->where('is_active', true)
                        ->with([
                            'inventories' => function (HasMany $inventories) use ($storeId): void {
                                $inventories->when(
                                    $storeId !== null,
                                    fn (Builder $query): Builder => $query->where('store_id', $storeId),
                                );
                            },
                        ]);
                },
            ])
            ->latest('published_at')
            ->get();

        return view('pos.index', [
            'products' => $products,
            'staffUser' => $staffUser,
            'stores' => $stores,
            'selectedStoreId' => $store->getKey(),
            'storeLabel' => $store->name,
            'idempotencyKey' => old('idempotency_key', (string) Str::uuid()),
            'completedSale' => $request->session()->get('completed_sale'),
        ]);
    }
}
