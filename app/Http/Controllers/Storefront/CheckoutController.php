<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Customers\ResolveCheckoutCustomer;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\ValidateStorefrontCouponRequest;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderWhatsAppNotifier;
use App\Services\RazorpayGateway;
use App\Services\RazorpayGatewayException;
use App\Services\StorefrontCouponService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function validateCoupon(
        ValidateStorefrontCouponRequest $request,
        StorefrontCouponService $couponService,
    ): JsonResponse {
        $attributes = $request->validated();
        $subtotal = $couponService->subtotalForCart($attributes['cart']);
        $quote = $couponService->quote(
            $attributes['code'],
            $subtotal,
            $attributes['email'] ?? null,
            false,
            $attributes['phone'] ?? null,
        );

        return response()->json([
            'code' => $quote['coupon']->code,
            'discount_amount' => $quote['discount_amount'],
            'subtotal' => $subtotal,
            'total' => round($subtotal - $quote['discount_amount'], 2),
        ]);
    }

    public function create(Request $request, RazorpayGateway $razorpayGateway): View
    {
        $customer = $request->user('customer');
        $addresses = collect();
        $defaultShippingAddress = null;

        if ($customer instanceof Customer && $customer->canAuthenticate()) {
            $addresses = $customer->addresses()
                ->orderByDesc('is_default_shipping')
                ->orderBy('label')
                ->get();
            $defaultShippingAddress = $addresses->firstWhere('is_default_shipping', true) ?? $addresses->first();
        } else {
            $customer = null;
        }

        return view('storefront.checkout', [
            'customer' => $customer,
            'addresses' => $addresses,
            'defaultShippingAddress' => $defaultShippingAddress,
            'razorpayEnabled' => $razorpayGateway->isConfigured(),
            'checkoutIdempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(
        StoreOrderRequest $request,
        ResolveCheckoutCustomer $resolveCheckoutCustomer,
        RazorpayGateway $razorpayGateway,
        StorefrontCouponService $couponService,
        OrderWhatsAppNotifier $orderWhatsAppNotifier,
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $idempotencyKey = $validated['idempotency_key'] ?? (string) Str::uuid();

        if ($validated['delivery_method'] === 'prepaid' && ! $razorpayGateway->isConfigured()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['payment' => ['Online payment is not configured yet. Please choose Cash on Delivery or contact the store.']],
                ], 422);
            }

            return back()->withInput()->withErrors([
                'payment' => 'Online payment is not configured yet. Please choose Cash on Delivery or contact the store.',
            ]);
        }

        $cart = collect($validated['cart']);
        $products = Product::query()
            ->whereIn('id', $cart->pluck('id')->unique())
            ->where('status', ProductStatus::Published->value)
            ->with(['variants' => fn ($query) => $query->where('is_active', true)])
            ->get()
            ->keyBy('id');

        if ($products->count() !== $cart->pluck('id')->unique()->count()) {
            throw ValidationException::withMessages([
                'cart' => 'One or more items are no longer available. Please update your bag.',
            ]);
        }

        $cart = $cart->map(function (array $item) use ($products): array {
            $product = $products->get((int) $item['id']);
            $variant = isset($item['variant_id'])
                ? $product->variants->firstWhere('id', (int) $item['variant_id'])
                : null;

            if (! $variant && ! empty($item['variant'])) {
                $parts = preg_split('/\s+[•·]\s+/', $item['variant'], 2);
                if (count($parts) === 2) {
                    $variant = $product->variants->first(
                        fn (ProductVariant $candidate): bool => $candidate->colour === $parts[0] && $candidate->size === $parts[1]
                    );
                }
            }

            if (! $variant || ! $variant->is_active) {
                throw ValidationException::withMessages([
                    'cart' => 'Please select a valid product size and colour for every item.',
                ]);
            }

            $item['variant_id'] = $variant->getKey();

            return $item;
        });

        ['order' => $order, 'payment' => $payment] = $this->resolveOrCreateIdempotentOrder(
            $validated,
            $cart,
            $products,
            $resolveCheckoutCustomer,
            $request,
            $idempotencyKey,
            $couponService,
        );

        if ($order->wasRecentlyCreated) {
            $orderWhatsAppNotifier->sendOrderConfirmation($order);
        }

        if ($payment->status === PaymentStatus::Paid
            || $order->payments()->where('status', PaymentStatus::Paid->value)->exists()) {
            $this->flashOrderConfirmation($request, $order, $payment);

            if ($request->expectsJson()) {
                return response()->json([
                    'already_paid' => true,
                    'redirect_url' => route('storefront.checkout'),
                ]);
            }

            return redirect()->route('storefront.checkout');
        }

        if ($validated['delivery_method'] === 'prepaid') {
            $razorpayOrderId = $payment->provider_reference;
            $amountPaise = (int) round((float) $order->total * 100);
            $currency = $payment->currency ?: 'INR';

            if (! $razorpayOrderId) {
                try {
                    $razorpayOrder = $razorpayGateway->createOrder($order);
                } catch (RazorpayGatewayException $exception) {
                    $payment->update([
                        'status' => PaymentStatus::Failed,
                        'failed_at' => now(),
                    ]);

                    if ($request->expectsJson()) {
                        return response()->json([
                            'errors' => ['payment' => [$exception->getMessage()]],
                        ], 502);
                    }

                    return back()->withInput()->withErrors(['payment' => $exception->getMessage()]);
                }

                $razorpayOrderId = $razorpayOrder['id'];
                $amountPaise = $razorpayOrder['amount'];
                $currency = $razorpayOrder['currency'] ?: 'INR';
                $payment->update(['provider_reference' => $razorpayOrderId]);
            }

            $checkout = [
                'key' => config('services.razorpay.key_id'),
                'order_id' => $razorpayOrderId,
                'payment_id' => $payment->getKey(),
                'amount' => $amountPaise,
                'currency' => $currency,
                'name' => trim($order->first_name.' '.$order->last_name),
                'email' => $order->customer_email,
                'contact' => $order->customer_phone,
                'order_number' => $order->order_number,
                'verify_url' => route('storefront.checkout.razorpay.verify'),
                'failed_url' => route('storefront.checkout.razorpay.failed'),
            ];

            if ($request->expectsJson()) {
                return response()->json(['razorpay_checkout' => $checkout]);
            }

            return back()->withInput()->withErrors([
                'payment' => 'Please enable JavaScript to continue to Razorpay Checkout.',
            ]);
        }

        $this->flashOrderConfirmation($request, $order, $payment);

        return redirect()->route('storefront.checkout');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  Collection<int, array<string, mixed>>  $cart
     * @param  Collection<int, Product>  $products
     * @return array{order: Order, payment: Payment}
     */
    private function resolveOrCreateIdempotentOrder(
        array $validated,
        Collection $cart,
        Collection $products,
        ResolveCheckoutCustomer $resolveCheckoutCustomer,
        Request $request,
        string $idempotencyKey,
        StorefrontCouponService $couponService,
    ): array {
        $authenticatedCustomer = $request->user('customer');

        try {
            return DB::transaction(function () use (
                $validated,
                $cart,
                $products,
                $authenticatedCustomer,
                $resolveCheckoutCustomer,
                $request,
                $idempotencyKey,
                $couponService,
            ): array {
                $existingPayment = Payment::query()
                    ->with('order')
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingPayment && $existingPayment->order) {
                    if ($existingPayment->status === PaymentStatus::Failed) {
                        throw ValidationException::withMessages([
                            'payment' => 'That payment attempt did not succeed. Please retry with a fresh payment attempt.',
                        ]);
                    }

                    return [
                        'order' => $existingPayment->order,
                        'payment' => $existingPayment,
                    ];
                }

                $requestedQuantities = $cart->groupBy('variant_id')
                    ->map(fn ($items): int => (int) $items->sum('qty'));
                $inventoriesByStore = Inventory::query()
                    ->whereIn('product_variant_id', $requestedQuantities->keys())
                    ->whereHas('store', fn ($query) => $query->where('is_active', true))
                    ->orderBy('store_id')
                    ->lockForUpdate()
                    ->get()
                    ->groupBy('store_id');
                $hasFulfillableStore = $inventoriesByStore->contains(function ($storeInventories) use ($requestedQuantities): bool {
                    return $requestedQuantities->every(function (int $quantity, $variantId) use ($storeInventories): bool {
                        $inventory = $storeInventories->first(
                            fn (Inventory $candidate): bool => (int) $candidate->product_variant_id === (int) $variantId,
                        );

                        return $inventory !== null && $inventory->availableQuantity() >= $quantity;
                    });
                });

                if (! $hasFulfillableStore) {
                    throw ValidationException::withMessages([
                        'cart' => 'Your bag has more stock than one boutique can fulfil. Reduce the quantity or update your bag and try again.',
                    ]);
                }

                $customer = $resolveCheckoutCustomer->handle(
                    $authenticatedCustomer instanceof Customer ? $authenticatedCustomer : null,
                    $validated,
                    $request,
                );

                $items = $cart->map(function (array $item) use ($products): array {
                    $product = $products->get((int) $item['id']);
                    $quantity = (int) $item['qty'];
                    $price = (float) $product->price;

                    return [
                        'product_id' => $product->getKey(),
                        'product_variant_id' => $item['variant_id'],
                        'product_name' => $product->name,
                        'variant' => $item['variant'] ?? null,
                        'quantity' => $quantity,
                        'unit_price' => $price,
                        'line_total' => round($price * $quantity, 2),
                    ];
                });
                $customerEmail = filled($validated['email'] ?? null)
                    ? strtolower(trim((string) $validated['email']))
                    : ($customer->email ? strtolower($customer->email) : null);
                $customerPhone = filled($validated['phone'] ?? null)
                    ? trim((string) $validated['phone'])
                    : $customer->phone;

                $subtotal = round($items->sum('line_total'), 2);
                $couponQuote = filled($validated['promo_code'] ?? null)
                    ? $couponService->quote(
                        $validated['promo_code'],
                        $subtotal,
                        $customerEmail,
                        lock: true,
                        phone: $customerPhone,
                    )
                    : null;
                $discountAmount = $couponQuote['discount_amount'] ?? 0.0;
                $total = round($subtotal - $discountAmount, 2);

                $order = Order::query()->create([
                    'order_number' => 'GNW-'.strtoupper(Str::random(12)),
                    'customer_id' => $customer->getKey(),
                    'coupon_id' => $couponQuote !== null ? $couponQuote['coupon']->getKey() : null,
                    'customer_email' => $customerEmail,
                    'customer_phone' => $customerPhone,
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'address' => $validated['address'],
                    'city' => $validated['city'],
                    'postal_code' => $validated['postal_code'],
                    'delivery_method' => $validated['delivery_method'],
                    'status' => 'pending',
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'total' => $total,
                ]);
                $order->items()->createMany($items->all());

                if ($couponQuote !== null) {
                    $couponQuote['coupon']->increment('usage_count');
                }

                $payment = $order->payments()->create([
                    'payment_method' => $validated['delivery_method'] === 'prepaid' ? 'razorpay' : 'cod',
                    'provider' => $validated['delivery_method'] === 'prepaid' ? 'razorpay' : 'cod',
                    'idempotency_key' => $idempotencyKey,
                    'status' => PaymentStatus::Pending,
                    'amount' => $total,
                    'currency' => 'INR',
                ]);

                return [
                    'order' => $order,
                    'payment' => $payment,
                ];
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            $existingPayment = Payment::query()
                ->with('order')
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingPayment && $existingPayment->order) {
                return [
                    'order' => $existingPayment->order,
                    'payment' => $existingPayment,
                ];
            }

            throw $exception;
        }
    }

    private function flashOrderConfirmation(Request $request, Order $order, Payment $payment): void
    {
        $isPaidOnline = $payment->status === PaymentStatus::Paid && $payment->provider === 'razorpay';

        $request->session()->flash('order_number', $order->order_number);
        $request->session()->flash('order_total', $order->total);
        $request->session()->flash('order_email', $order->customer_email);
        $request->session()->flash('order_phone', $order->customer_phone);
        $request->session()->flash('order_delivery', $isPaidOnline ? 'razorpay' : $order->delivery_method);
        $request->session()->flash('order_name', trim($order->first_name.' '.$order->last_name));

        if ($isPaidOnline) {
            $request->session()->flash('payment_status', 'paid');
            if ($payment->provider_reference) {
                $request->session()->flash('payment_reference', $payment->provider_reference);
            }
        }
    }
}
