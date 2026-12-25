<?php

namespace App\Actions\Pos;

use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Enums\UserPermission;
use App\Models\AuditLog;
use App\Models\Inventory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinalizePosSale
{
    /** @param array<string, mixed> $attributes */
    public function handle(User $user, array $attributes, Request $request): Sale
    {
        try {
            return DB::transaction(function () use ($user, $attributes, $request): Sale {
                $staffUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
                if (! $staffUser->is_active || ! $staffUser->hasPermission(UserPermission::UsePointOfSale)) {
                    throw new AuthorizationException('This staff account cannot use the POS.');
                }

                $storeQuery = Store::query()->where('is_active', true)->lockForUpdate();
                $store = $staffUser->isCashier()
                    ? $storeQuery->find($staffUser->store_id)
                    : $storeQuery->find($attributes['store_id'] ?? null);

                if (! $store || ! $staffUser->canAccessStore($store)) {
                    throw ValidationException::withMessages([
                        'store_id' => 'Choose an active store that this staff account can access.',
                    ]);
                }

                $idempotencyKey = (string) $attributes['idempotency_key'];
                $existingSale = $this->findSaleByIdempotencyKey($idempotencyKey, $staffUser, $store->getKey());
                if ($existingSale) {
                    return $existingSale;
                }

                $items = collect($attributes['items']);
                $variantIds = $items->pluck('variant_id')->map(fn ($id): int => (int) $id)->all();
                $variants = ProductVariant::query()
                    ->whereIn('id', $variantIds)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($variants->count() !== count($variantIds)) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more selected variants are no longer active. Refresh the POS and try again.',
                    ]);
                }

                $productIds = $variants->pluck('product_id')->unique()->sort()->values()->all();
                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->where('status', ProductStatus::Published->value)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($products->count() !== count($productIds)) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more products are no longer available for sale.',
                    ]);
                }

                $inventories = Inventory::query()
                    ->where('store_id', $store->getKey())
                    ->whereIn('product_variant_id', $variantIds)
                    ->orderBy('product_variant_id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('product_variant_id');

                $existingSale = $this->findSaleByIdempotencyKey($idempotencyKey, $staffUser, $store->getKey());
                if ($existingSale) {
                    return $existingSale;
                }

                $saleItems = [];
                $subtotal = 0.0;
                foreach ($items as $item) {
                    $variant = $variants->get((int) $item['variant_id']);
                    $product = $products->get($variant->product_id);
                    $inventory = $inventories->get($variant->getKey());
                    $quantity = (int) $item['quantity'];

                    if (! $inventory || $inventory->availableQuantity() < $quantity) {
                        throw ValidationException::withMessages([
                            'items' => "Insufficient available stock for {$product->name} ({$variant->colour} · {$variant->size}).",
                        ]);
                    }

                    $unitPrice = round((float) $product->price, 2);
                    $lineTotal = round($unitPrice * $quantity, 2);
                    $subtotal = round($subtotal + $lineTotal, 2);
                    $saleItems[] = [
                        'variant' => $variant,
                        'product' => $product,
                        'inventory' => $inventory,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'line_total' => $lineTotal,
                    ];
                }

                $discountType = $attributes['discount_type'] ?? null;
                $discountValue = round((float) ($attributes['discount_value'] ?? 0), 2);
                if ($discountValue > 0 && ! in_array($discountType, ['fixed', 'percentage'], true)) {
                    throw ValidationException::withMessages([
                        'discount_type' => 'Choose a valid discount type.',
                    ]);
                }
                if ($discountType === 'percentage' && $discountValue > 100) {
                    throw ValidationException::withMessages([
                        'discount_value' => 'A percentage discount cannot exceed 100%.',
                    ]);
                }

                $discountTotal = match ($discountType) {
                    'percentage' => round($subtotal * $discountValue / 100, 2),
                    'fixed' => $discountValue,
                    default => 0.0,
                };
                if ($discountTotal > $subtotal) {
                    throw ValidationException::withMessages([
                        'discount_value' => 'The discount cannot be greater than the sale subtotal.',
                    ]);
                }

                $discountShares = $this->allocateDiscount($saleItems, $subtotal, $discountTotal);
                foreach ($saleItems as $index => &$saleItem) {
                    $saleItem['discount_amount'] = $discountShares[$index];
                    $saleItem['line_total'] = round($saleItem['line_total'] - $discountShares[$index], 2);
                }
                unset($saleItem);
                $total = round($subtotal - $discountTotal, 2);

                $now = now();
                $sale = Sale::query()->create([
                    'store_id' => $store->getKey(),
                    'cashier_id' => $staffUser->getKey(),
                    'status' => SaleStatus::Completed,
                    'subtotal' => $subtotal,
                    'discount_total' => $discountTotal,
                    'tax_total' => 0,
                    'total' => $total,
                    'currency' => 'INR',
                    'completed_at' => $now,
                ]);

                foreach ($saleItems as $item) {
                    /** @var ProductVariant $variant */
                    $variant = $item['variant'];
                    /** @var Product $product */
                    $product = $item['product'];
                    /** @var Inventory $inventory */
                    $inventory = $item['inventory'];
                    $quantity = $item['quantity'];
                    $quantityBefore = $inventory->quantity_on_hand;
                    $quantityAfter = $quantityBefore - $quantity;

                    $sale->items()->create([
                        'product_variant_id' => $variant->getKey(),
                        'product_name' => $product->name,
                        'sku' => $variant->sku,
                        'barcode' => $variant->barcode,
                        'size' => $variant->size,
                        'colour' => $variant->colour,
                        'quantity' => $quantity,
                        'unit_price' => $item['unit_price'],
                        'discount_amount' => $item['discount_amount'],
                        'tax_amount' => 0,
                        'line_total' => $item['line_total'],
                    ]);

                    $inventory->update([
                        'quantity_on_hand' => $quantityAfter,
                        'version' => $inventory->version + 1,
                    ]);
                    StockMovement::query()->create([
                        'inventory_id' => $inventory->getKey(),
                        'product_variant_id' => $variant->getKey(),
                        'store_id' => $store->getKey(),
                        'actor_id' => $staffUser->getKey(),
                        'movement_type' => StockMovementType::Sale,
                        'quantity_change' => -$quantity,
                        'quantity_before' => $quantityBefore,
                        'quantity_after' => $quantityAfter,
                        'reason_code' => 'pos_sale',
                        'note' => 'Stock sold on '.$sale->sale_number.'.',
                        'occurred_at' => $now,
                    ]);
                }

                $sale->payments()->create([
                    'payment_method' => $attributes['payment_method'],
                    'status' => PaymentStatus::Paid,
                    'amount' => $total,
                    'currency' => 'INR',
                    'idempotency_key' => $idempotencyKey,
                    'paid_at' => $now,
                ]);

                AuditLog::record(
                    event: 'pos.sale.completed',
                    actor: $staffUser,
                    auditable: $sale,
                    newValues: [
                        'sale_number' => $sale->sale_number,
                        'store_id' => $store->getKey(),
                        'total' => $total,
                        'discount_type' => $discountValue > 0 ? $discountType : null,
                        'discount_value' => $discountValue,
                        'discount_total' => $discountTotal,
                        'payment_method' => $attributes['payment_method'],
                        'item_count' => count($saleItems),
                    ],
                    request: $request,
                );

                return $sale->load(['items', 'payments']);
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            $storeId = $user->isCashier() ? $user->store_id : (int) ($attributes['store_id'] ?? 0);
            $existingSale = $this->findSaleByIdempotencyKey(
                (string) $attributes['idempotency_key'],
                $user,
                (int) $storeId,
            );
            if ($existingSale) {
                return $existingSale;
            }

            throw $exception;
        }
    }

    private function findSaleByIdempotencyKey(string $idempotencyKey, User $user, int $storeId): ?Sale
    {
        return Payment::query()
            ->where('idempotency_key', $idempotencyKey)
            ->whereNotNull('sale_id')
            ->whereHas('sale', fn ($query) => $query
                ->where('store_id', $storeId)
                ->where('cashier_id', $user->getKey()))
            ->with(['sale.items', 'sale.payments'])
            ->first()
            ?->sale;
    }

    /**
     * @param  list<array{line_total: float|int}>  $saleItems
     * @return list<float>
     */
    private function allocateDiscount(array $saleItems, float $subtotal, float $discountTotal): array
    {
        if ($discountTotal <= 0 || $subtotal <= 0) {
            return array_fill(0, count($saleItems), 0.0);
        }

        $subtotalCents = (int) round($subtotal * 100);
        $discountCents = (int) round($discountTotal * 100);
        $shares = [];
        $remainders = [];
        $grossCents = [];

        foreach ($saleItems as $index => $item) {
            $itemCents = (int) round((float) $item['line_total'] * 100);
            $exactShare = $discountCents * ($itemCents / $subtotalCents);
            $shares[$index] = min($itemCents, (int) floor($exactShare));
            $remainders[$index] = $exactShare - $shares[$index];
            $grossCents[$index] = $itemCents;
        }

        $remainingCents = $discountCents - array_sum($shares);
        arsort($remainders, SORT_NUMERIC);
        foreach (array_keys($remainders) as $index) {
            if ($remainingCents === 0) {
                break;
            }
            if ($shares[$index] < $grossCents[$index]) {
                $shares[$index]++;
                $remainingCents--;
            }
        }

        return array_map(fn (int $share): float => $share / 100, array_values($shares));
    }
}
