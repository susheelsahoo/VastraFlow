<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Customers\ResolveCheckoutCustomer;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function create(Request $request, RazorpayService $razorpay): View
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
            'razorpayEnabled' => $razorpay->isConfigured(),
        ]);
    }

    public function store(
        StoreOrderRequest $request,
        ResolveCheckoutCustomer $resolveCheckoutCustomer,
    ): RedirectResponse {
        $validated = $request->validated();

        try {
            ['cart' => $cart, 'products' => $products] = $this->resolveValidatedCart($validated['cart']);
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        $order = $this->createOrderWithItems(
            $validated,
            $cart,
            $products,
            $resolveCheckoutCustomer,
            $request,
            paymentAttributes: [
                'payment_method' => $validated['delivery_method'] === 'cod' ? 'cod' : 'prepaid',
                'provider' => 'manual',
                'status' => PaymentStatus::Pending,
            ],
        );

        return redirect()->route('storefront.checkout')->with([
            'order_number' => $order->order_number,
            'order_total' => $order->total,
            'order_email' => $order->customer_email,
            'order_delivery' => $order->delivery_method,
            'order_name' => trim($order->first_name.' '.$order->last_name),
        ]);
    }

    public function createRazorpayOrder(
        StoreOrderRequest $request,
        ResolveCheckoutCustomer $resolveCheckoutCustomer,
        RazorpayService $razorpay,
    ): JsonResponse {
        if (! $razorpay->isConfigured()) {
            return response()->json(['message' => 'Online payments are currently unavailable. Please choose Cash on Delivery.'], 503);
        }

        $validated = $request->validated();
        ['cart' => $cart, 'products' => $products] = $this->resolveValidatedCart($validated['cart']);

        $subtotal = $this->calculateCartSubtotal($cart, $products);
        $amountPaise = (int) round($subtotal * 100);
        $orderNumber = 'GNW-'.strtoupper(Str::random(12));

        try {
            $razorpayOrder = $razorpay->createOrder($amountPaise, $orderNumber, [
                'customer_email' => strtolower($validated['email']),
                'order_number' => $orderNumber,
            ]);
        } catch (Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        $order = $this->createOrderWithItems(
            $validated,
            $cart,
            $products,
            $resolveCheckoutCustomer,
            $request,
            orderNumber: $orderNumber,
            paymentAttributes: [
                'payment_method' => 'razorpay',
                'provider' => 'razorpay',
                'idempotency_key' => $razorpayOrder['id'],
                'status' => PaymentStatus::Pending,
            ],
        );

        return response()->json([
            'order_id' => $order->getKey(),
            'order_number' => $order->order_number,
            'razorpay_order_id' => $razorpayOrder['id'],
            'amount' => $razorpayOrder['amount'],
            'currency' => $razorpayOrder['currency'] ?? 'INR',
            'key' => $razorpay->keyId(),
            'name' => config('app.name', 'Gurniwaz Boutique'),
            'description' => 'Order '.$order->order_number,
            'prefill' => [
                'name' => trim($order->first_name.' '.$order->last_name),
                'email' => $order->customer_email,
            ],
        ]);
    }

    public function verifyRazorpayPayment(Request $request, RazorpayService $razorpay): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'min:1'],
            'razorpay_order_id' => ['required', 'string', 'max:160'],
            'razorpay_payment_id' => ['required', 'string', 'max:160'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $payment = Payment::query()
            ->with('order')
            ->where('order_id', $validated['order_id'])
            ->where('idempotency_key', $validated['razorpay_order_id'])
            ->first();

        if (! $payment || ! $payment->order) {
            return response()->json(['message' => 'Unable to match this payment to an order.'], 404);
        }

        if (! $razorpay->verifyPaymentSignature(
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature'],
        )) {
            return response()->json(['message' => 'Payment signature verification failed.'], 422);
        }

        DB::transaction(function () use ($payment, $validated): void {
            if ($payment->status !== PaymentStatus::Paid) {
                $payment->update([
                    'provider_reference' => $validated['razorpay_payment_id'],
                    'status' => PaymentStatus::Paid,
                    'paid_at' => now(),
                    'failed_at' => null,
                ]);
            }

            if (in_array($payment->order->status, ['pending', 'payment_failed'], true)) {
                $payment->order->update(['status' => 'confirmed']);
            }
        });

        $order = $payment->order;
        $request->session()->flash('order_number', $order->order_number);
        $request->session()->flash('order_total', $order->total);
        $request->session()->flash('order_email', $order->customer_email);
        $request->session()->flash('order_delivery', 'razorpay');
        $request->session()->flash('order_name', trim($order->first_name.' '.$order->last_name));
        $request->session()->flash('payment_reference', $validated['razorpay_payment_id']);
        $request->session()->flash('payment_status', 'paid');

        return response()->json([
            'verified' => true,
            'order_number' => $order->order_number,
            'redirect_url' => route('storefront.checkout'),
        ]);
    }

    public function recordRazorpayFailure(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'min:1'],
            'razorpay_order_id' => ['required', 'string', 'max:160'],
            'razorpay_payment_id' => ['nullable', 'string', 'max:160'],
            'error_description' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = Payment::query()
            ->with('order')
            ->where('order_id', $validated['order_id'])
            ->where('idempotency_key', $validated['razorpay_order_id'])
            ->first();

        if ($payment && $payment->status !== PaymentStatus::Paid) {
            $update = [
                'status' => PaymentStatus::Failed,
                'failed_at' => now(),
            ];
            if (! empty($validated['razorpay_payment_id'])) {
                $update['provider_reference'] = $validated['razorpay_payment_id'];
            }
            $payment->update($update);

            if ($payment->order && $payment->order->status === 'pending') {
                $payment->order->update(['status' => 'payment_failed']);
            }
        }

        return response()->json([
            'recorded' => true,
            'message' => $validated['error_description'] ?: 'Payment failed. Please try again or choose Cash on Delivery.',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $cartItems
     * @return array{cart: Collection<int, array<string, mixed>>, products: Collection<int, Product>}
     */
    private function resolveValidatedCart(array $cartItems): array
    {
        $cart = collect($cartItems);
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

        $validatedCart = $cart->map(function (array $item) use ($products): array {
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

        return [
            'cart' => $validatedCart,
            'products' => $products,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $cart
     * @param  Collection<int, Product>  $products
     */
    private function calculateCartSubtotal(Collection $cart, Collection $products): float
    {
        return round($cart->sum(function (array $item) use ($products): float {
            $product = $products->get((int) $item['id']);

            return round((float) $product->price * (int) $item['qty'], 2);
        }), 2);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  Collection<int, array<string, mixed>>  $cart
     * @param  Collection<int, Product>  $products
     * @param  array<string, mixed>  $paymentAttributes
     */
    private function createOrderWithItems(
        array $validated,
        Collection $cart,
        Collection $products,
        ResolveCheckoutCustomer $resolveCheckoutCustomer,
        Request $request,
        ?string $orderNumber = null,
        array $paymentAttributes = [],
    ): Order {
        $authenticatedCustomer = $request->user('customer');

        return DB::transaction(function () use (
            $validated,
            $cart,
            $products,
            $authenticatedCustomer,
            $resolveCheckoutCustomer,
            $request,
            $orderNumber,
            $paymentAttributes,
        ): Order {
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
            $subtotal = round($items->sum('line_total'), 2);

            $order = Order::query()->create([
                'order_number' => $orderNumber ?? 'GNW-'.strtoupper(Str::random(12)),
                'customer_id' => $customer->getKey(),
                'customer_email' => strtolower($validated['email']),
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'postal_code' => $validated['postal_code'],
                'delivery_method' => $validated['delivery_method'],
                'status' => 'pending',
                'subtotal' => $subtotal,
                'total' => $subtotal,
            ]);
            $order->items()->createMany($items->all());

            if ($paymentAttributes !== []) {
                $order->payments()->create(array_merge([
                    'amount' => $subtotal,
                    'currency' => 'INR',
                ], $paymentAttributes));
            }

            return $order;
        });
    }
}
