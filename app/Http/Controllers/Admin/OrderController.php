<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\ReserveOrderItem;
use App\Actions\Inventory\TransitionInventoryReservation;
use App\Enums\InventoryReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        $status = $request->string('status')->toString();
        if (! in_array($status, ['pending', 'processing', 'fulfilled', 'cancelled'], true)) {
            $status = '';
        }
        $search = mb_substr($request->string('search')->trim()->toString(), 0, 100);
        $orderSummary = Order::query()
            ->select('status')
            ->selectRaw('COUNT(*) as order_count')
            ->groupBy('status')
            ->pluck('order_count', 'status');
        $orders = Order::query()
            ->with(['items', 'store'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($orderQuery) use ($search): void {
                $orderQuery->whereLike('order_number', "%{$search}%")
                    ->orWhereLike('customer_email', "%{$search}%")
                    ->orWhereLike('customer_phone', "%{$search}%")
                    ->orWhereLike('first_name', "%{$search}%")
                    ->orWhereLike('last_name', "%{$search}%")
                    ->orWhereHas('items', fn ($itemQuery) => $itemQuery->whereLike('product_name', "%{$search}%"));
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'orderSummary' => $orderSummary,
            'search' => $search,
            'selectedStatus' => $status,
            'stores' => Store::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'items',
            'payments',
            'reservations.inventory.store',
            'shipment.store',
            'store',
        ]);

        return view('admin.orders.show', ['order' => $order]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);
        $validated = $request->validate([
            'status' => ['required', 'in:pending,processing,fulfilled,cancelled'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
        ]);

        DB::transaction(function () use ($request, $order, $validated): void {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->getKey());
            $current = $lockedOrder->status;
            $target = $validated['status'];

            if ($current === $target) {
                return;
            }

            $allowed = [
                'pending' => ['processing', 'cancelled'],
                'processing' => ['fulfilled', 'cancelled'],
                'fulfilled' => [],
                'cancelled' => [],
            ];
            if (! in_array($target, $allowed[$current] ?? [], true)) {
                abort(422, 'This order status transition is not allowed.');
            }

            $oldValues = $lockedOrder->getAttributes();
            $actor = $request->user();

            if ($target === 'processing') {
                $store = Store::query()->where('is_active', true)->find($validated['store_id'] ?? null);
                if (! $store) {
                    throw ValidationException::withMessages([
                        'store_id' => 'Choose an active fulfilment store to start processing.',
                    ]);
                }

                $lockedOrder->update(['status' => 'processing', 'store_id' => $store->getKey()]);
                foreach ($lockedOrder->items as $item) {
                    if (! $item->product_variant_id) {
                        throw ValidationException::withMessages([
                            'order' => 'An order item is missing its product variant and cannot reserve stock.',
                        ]);
                    }
                    $inventory = Inventory::query()
                        ->where('store_id', $store->getKey())
                        ->where('product_variant_id', $item->product_variant_id)
                        ->first();
                    if (! $inventory) {
                        throw ValidationException::withMessages([
                            'store_id' => 'The selected store has no inventory record for every item in this order.',
                        ]);
                    }
                    app(ReserveOrderItem::class)->handle($item, $inventory, actor: $actor);
                }
            } elseif ($target === 'fulfilled') {
                $reservations = $lockedOrder->reservations()->where('status', InventoryReservationStatus::Active->value)->get();
                if ($reservations->count() !== $lockedOrder->items->count()) {
                    throw ValidationException::withMessages([
                        'order' => 'Every order item must have an active stock reservation before fulfilment.',
                    ]);
                }
                foreach ($reservations as $reservation) {
                    app(TransitionInventoryReservation::class)->handle($reservation, InventoryReservationStatus::Fulfilled, $actor);
                }
                $lockedOrder->update(['status' => 'fulfilled', 'completed_at' => now()]);
            } else {
                foreach ($lockedOrder->reservations()->where('status', InventoryReservationStatus::Active->value)->get() as $reservation) {
                    app(TransitionInventoryReservation::class)->handle($reservation, InventoryReservationStatus::Released, $actor);
                }
                $lockedOrder->update(['status' => 'cancelled', 'completed_at' => null]);
            }

            AuditLog::record('order.status_updated', $actor, $lockedOrder, $oldValues, $lockedOrder->refresh()->getAttributes(), $request);
        });

        return back()->with('success', 'Order status updated.');
    }
}
