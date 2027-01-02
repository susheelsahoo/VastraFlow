<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StorefrontCouponService
{
    /**
     * @return array{coupon: Coupon, discount_amount: float}
     */
    public function quote(string $code, float $subtotal, ?string $email = null, bool $lock = false, ?string $phone = null): array
    {
        $couponQuery = Coupon::query()->where('code', Str::upper(trim($code)));
        if ($lock) {
            $couponQuery->lockForUpdate();
        }

        $coupon = $couponQuery->first();
        if (! $coupon instanceof Coupon || ! $coupon->is_active) {
            $this->reject('This promo code is invalid or inactive.');
        }

        $currentTime = now();
        if (($coupon->starts_at !== null && $currentTime->lt($coupon->starts_at))
            || ($coupon->ends_at !== null && $currentTime->gt($coupon->ends_at))) {
            $this->reject('This promo code is not currently available.');
        }

        if ($coupon->usage_limit !== null && $coupon->usage_count >= $coupon->usage_limit) {
            $this->reject('This promo code has reached its usage limit.');
        }

        if ($coupon->minimum_order_amount !== null && $subtotal < (float) $coupon->minimum_order_amount) {
            $this->reject('Your order does not meet the minimum amount for this promo code.');
        }

        if (($email !== null || $phone !== null) && $coupon->per_customer_limit !== null) {
            $customerUsageQuery = Order::query()->where('coupon_id', $coupon->getKey());
            if ($email !== null && trim($email) !== '') {
                $customerUsageQuery->whereRaw('LOWER(customer_email) = ?', [Str::lower(trim($email))]);
            } elseif ($phone !== null && trim($phone) !== '') {
                $customerUsageQuery->where('customer_phone', trim($phone));
            }
            $customerUsage = $customerUsageQuery->count();

            if ($customerUsage >= $coupon->per_customer_limit) {
                $this->reject('You have reached the usage limit for this promo code.');
            }
        }

        $discount = $coupon->discount_type === 'percentage'
            ? $subtotal * (float) $coupon->discount_value / 100
            : (float) $coupon->discount_value;

        if ($coupon->maximum_discount_amount !== null) {
            $discount = min($discount, (float) $coupon->maximum_discount_amount);
        }

        return [
            'coupon' => $coupon,
            'discount_amount' => round(min($subtotal, $discount), 2),
        ];
    }

    /** @param list<array{id: int|string, qty: int|string}> $cart */
    public function subtotalForCart(array $cart): float
    {
        $quantities = collect($cart)
            ->groupBy(fn (array $item): int => (int) $item['id'])
            ->map(fn ($items): int => (int) $items->sum(fn (array $item): int => (int) $item['qty']));
        $products = Product::query()
            ->whereIn('id', $quantities->keys())
            ->where('status', ProductStatus::Published->value)
            ->get()
            ->keyBy('id');

        if ($products->count() !== $quantities->count()) {
            $this->reject('One or more items are no longer available. Please update your bag.');
        }

        return round($quantities->sum(
            fn (int $quantity, int $productId): float => (float) $products->get($productId)->price * $quantity,
        ), 2);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['promo_code' => $message]);
    }
}
