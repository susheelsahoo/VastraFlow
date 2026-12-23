<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Customers\ResolveCheckoutCustomer;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request): View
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
        ]);
    }

    public function store(
        StoreOrderRequest $request,
        ResolveCheckoutCustomer $resolveCheckoutCustomer,
    ): RedirectResponse {
        $validated = $request->validated();
        $cart = collect($validated['cart']);
        $products = Product::query()
            ->whereIn('id', $cart->pluck('id')->unique())
            ->where('status', ProductStatus::Published->value)
            ->with(['variants' => fn ($query) => $query->where('is_active', true)])
            ->get()
            ->keyBy('id');

        if ($products->count() !== $cart->pluck('id')->unique()->count()) {
            return back()->withInput()->withErrors(['cart' => 'One or more items are no longer available. Please update your bag.']);
        }

        $cart = $cart->map(function (array $item) use ($products): array {
            $product = $products->get((int) $item['id']);
            $variant = isset($item['variant_id'])
                ? $product->variants->firstWhere('id', (int) $item['variant_id'])
                : null;

            if (! $variant && ! empty($item['variant'])) {
                $parts = preg_split('/\s+[•·]\s+/', $item['variant'], 2);
                if (count($parts) === 2) {
                    $variant = $product->variants->first(fn (ProductVariant $candidate): bool => $candidate->colour === $parts[0] && $candidate->size === $parts[1]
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

        $authenticatedCustomer = $request->user('customer');

        $order = DB::transaction(function () use ($validated, $cart, $products, $authenticatedCustomer, $resolveCheckoutCustomer, $request): Order {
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
            $subtotal = round($items->sum('line_total'), 2);

            $order = Order::query()->create([
                'order_number' => 'GNW-'.strtoupper(Str::random(12)),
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

            return $order;
        });

        return redirect()->route('storefront.checkout')->with([
            'order_number' => $order->order_number,
            'order_total' => $order->total,
            'order_email' => $order->customer_email,
            'order_delivery' => $order->delivery_method,
            'order_name' => trim($order->first_name.' '.$order->last_name),
        ]);
    }
}
