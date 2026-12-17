<?php

namespace App\Actions\Inventory;

use App\Enums\InventoryReservationStatus;
use App\Models\AuditLog;
use App\Models\Inventory;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReserveOrderItem
{
    public function handle(
        OrderItem $orderItem,
        Inventory $inventory,
        ?Carbon $expiresAt = null,
        ?User $actor = null,
    ): InventoryReservation {
        return DB::transaction(function () use ($orderItem, $inventory, $expiresAt, $actor): InventoryReservation {
            $lockedOrderItem = OrderItem::query()->lockForUpdate()->findOrFail($orderItem->getKey());
            $order = Order::query()->lockForUpdate()->findOrFail($lockedOrderItem->order_id);

            if (! in_array($order->status, ['pending', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Only pending or processing orders can reserve stock.',
                ]);
            }

            if (! $lockedOrderItem->product_variant_id
                || (int) $lockedOrderItem->product_variant_id !== (int) $inventory->product_variant_id) {
                throw ValidationException::withMessages([
                    'variant' => 'The selected inventory does not match the order item variant.',
                ]);
            }

            if ($order->store_id !== null && (int) $order->store_id !== (int) $inventory->store_id) {
                throw ValidationException::withMessages([
                    'store' => 'All items in this order must use its assigned fulfilment store.',
                ]);
            }

            $existingReservation = InventoryReservation::query()
                ->where('order_item_id', $lockedOrderItem->getKey())
                ->lockForUpdate()
                ->first();

            if ($existingReservation) {
                if ($existingReservation->status === InventoryReservationStatus::Active
                    && (int) $existingReservation->inventory_id === (int) $inventory->getKey()
                    && (int) $existingReservation->quantity === (int) $lockedOrderItem->quantity) {
                    return $existingReservation;
                }

                throw ValidationException::withMessages([
                    'reservation' => 'This order item already has a reservation and cannot be reserved again.',
                ]);
            }

            $lockedInventory = Inventory::query()->lockForUpdate()->findOrFail($inventory->getKey());
            $quantity = (int) $lockedOrderItem->quantity;
            if ($lockedInventory->availableQuantity() < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'There is not enough available stock at the selected store.',
                ]);
            }

            if ($order->store_id === null) {
                $order->update(['store_id' => $lockedInventory->store_id]);
            }

            $oldValues = [
                'quantity_reserved' => $lockedInventory->quantity_reserved,
                'version' => $lockedInventory->version,
            ];
            $lockedInventory->update([
                'quantity_reserved' => $lockedInventory->quantity_reserved + $quantity,
                'version' => $lockedInventory->version + 1,
            ]);

            $reservation = InventoryReservation::query()->create([
                'order_id' => $order->getKey(),
                'order_item_id' => $lockedOrderItem->getKey(),
                'inventory_id' => $lockedInventory->getKey(),
                'quantity' => $quantity,
                'status' => InventoryReservationStatus::Active,
                'expires_at' => $expiresAt,
            ]);

            AuditLog::record(
                'inventory.reserved',
                $actor,
                $lockedInventory,
                $oldValues,
                [
                    'quantity_reserved' => $lockedInventory->quantity_reserved,
                    'version' => $lockedInventory->version,
                    'reservation_id' => $reservation->getKey(),
                    'order_id' => $order->getKey(),
                    'order_item_id' => $lockedOrderItem->getKey(),
                ],
            );

            return $reservation;
        });
    }
}
