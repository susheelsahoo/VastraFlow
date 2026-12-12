<?php

namespace App\Http\Controllers\Pos;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosPreviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $staffUser */
        $staffUser = $request->user();
        $staffUser->loadMissing('store:id,name,code');

        $storeId = $staffUser->isCashier() ? $staffUser->store_id : null;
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
            'storeLabel' => $staffUser->store?->name ?? 'All stores',
        ]);
    }
}
