<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\ReserveOrderItem;
use App\Actions\Inventory\TransitionInventoryReservation;
use App\Enums\InventoryReservationStatus;
use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Store;
use App\Services\OrderWhatsAppNotifier;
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
        if (! in_array($status, ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'fulfilled', 'cancelled'], true)) {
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
            'customer',
            'items',
            'payments',
            'reservations.inventory.store',
            'shipment.store',
            'store',
        ]);

        return view('admin.orders.show', ['order' => $order]);
    }

    public function resendStatusNotification(Order $order, OrderWhatsAppNotifier $orderWhatsAppNotifier): RedirectResponse
    {
        Gate::authorize('update', $order);

        $result = $orderWhatsAppNotifier->sendOrderStatusNotification($order);

        if ($result['success']) {
            return back()->with('success', 'WhatsApp notification sent for the current order status.');
        }

        $statusMessage = $result['status'] !== null ? ' (HTTP '.$result['status'].')' : '';

        return back()->with('error', $result['message'].$statusMessage);
    }

    public function update(Request $request, Order $order, OrderWhatsAppNotifier $orderWhatsAppNotifier): RedirectResponse
    {
        Gate::authorize('update', $order);
        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,processing,shipped,delivered,fulfilled,cancelled'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
        ]);

        $changedOrderId = null;

        DB::transaction(function () use ($request, $order, $validated, &$changedOrderId): void {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->getKey());
            $current = $lockedOrder->status;
            $target = $validated['status'];

            if ($current === $target) {
                return;
            }

            $allowed = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['processing', 'cancelled'],
                'processing' => ['shipped', 'cancelled'],
                'shipped' => ['delivered'],
                'delivered' => [],
                'fulfilled' => [],
                'cancelled' => [],
            ];
            if (! in_array($target, $allowed[$current] ?? [], true)) {
                abort(422, 'This order status transition is not allowed.');
            }

            $oldValues = $lockedOrder->getAttributes();
            $actor = $request->user();

            if ($target === 'confirmed') {
                $lockedOrder->update(['status' => 'confirmed']);
            } elseif ($target === 'processing') {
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
            } elseif ($target === 'shipped') {
                $reservations = $lockedOrder->reservations()->where('status', InventoryReservationStatus::Active->value)->get();
                if ($reservations->count() !== $lockedOrder->items->count()) {
                    throw ValidationException::withMessages([
                        'order' => 'Every order item must have an active stock reservation before fulfilment.',
                    ]);
                }
                foreach ($reservations as $reservation) {
                    app(TransitionInventoryReservation::class)->handle($reservation, InventoryReservationStatus::Fulfilled, $actor);
                }
                $lockedOrder->update(['status' => 'shipped', 'completed_at' => null]);
                $shipment = $lockedOrder->shipment()->first();

                if ($shipment) {
                    $shipment->update([
                        'store_id' => $lockedOrder->store_id,
                        'tracking_number' => $validated['tracking_number'] ?? $shipment->tracking_number,
                        'status' => ShipmentStatus::Shipped,
                        'shipped_at' => now(),
                    ]);
                } else {
                    $lockedOrder->shipment()->create([
                        'store_id' => $lockedOrder->store_id,
                        'tracking_number' => $validated['tracking_number'] ?? null,
                        'status' => ShipmentStatus::Shipped,
                        'shipped_at' => now(),
                    ]);
                }
            } elseif ($target === 'delivered') {
                $shipment = $lockedOrder->shipment()->first();

                if (! $shipment || $shipment->status !== ShipmentStatus::Shipped) {
                    throw ValidationException::withMessages([
                        'order' => 'The order must have a shipped shipment before it can be marked delivered.',
                    ]);
                }

                $shipment->update([
                    'status' => ShipmentStatus::Delivered,
                    'delivered_at' => now(),
                ]);
                $lockedOrder->update(['status' => 'delivered', 'completed_at' => now()]);
            } else {
                foreach ($lockedOrder->reservations()->where('status', InventoryReservationStatus::Active->value)->get() as $reservation) {
                    app(TransitionInventoryReservation::class)->handle($reservation, InventoryReservationStatus::Released, $actor);
                }
                $lockedOrder->update(['status' => 'cancelled', 'completed_at' => null]);
            }

            $changedOrderId = $lockedOrder->getKey();
            AuditLog::record('order.status_updated', $actor, $lockedOrder, $oldValues, $lockedOrder->refresh()->getAttributes(), $request);
        });

        if ($changedOrderId !== null) {
            $changedOrder = Order::query()->find($changedOrderId);

            if ($changedOrder instanceof Order) {
                $orderWhatsAppNotifier->sendOrderStatusNotification($changedOrder);
            }
        }

        return back()->with('success', 'Order status updated.');
    }
}
