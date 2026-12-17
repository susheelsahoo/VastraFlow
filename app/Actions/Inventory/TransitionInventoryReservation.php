<?php

namespace App\Actions\Inventory;

use App\Enums\InventoryReservationStatus;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\Inventory;
use App\Models\InventoryReservation;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransitionInventoryReservation
{
    public function handle(
        InventoryReservation $reservation,
        InventoryReservationStatus $targetStatus,
        ?User $actor = null,
    ): InventoryReservation {
        if ($targetStatus === InventoryReservationStatus::Active) {
            throw ValidationException::withMessages([
                'status' => 'A reservation cannot return to active after it has left the active state.',
            ]);
        }

        return DB::transaction(function () use ($reservation, $targetStatus, $actor): InventoryReservation {
            $lockedReservation = InventoryReservation::query()->lockForUpdate()->findOrFail($reservation->getKey());

            if ($lockedReservation->status === $targetStatus) {
                return $lockedReservation;
            }

            if ($lockedReservation->status !== InventoryReservationStatus::Active) {
                throw ValidationException::withMessages([
                    'status' => 'Only active reservations can be fulfilled, released, or expired.',
                ]);
            }

            if ($targetStatus !== InventoryReservationStatus::Expired
                && $lockedReservation->expires_at?->isPast()) {
                throw ValidationException::withMessages([
                    'status' => 'This reservation has expired and must be released as expired.',
                ]);
            }

            $inventory = Inventory::query()->lockForUpdate()->findOrFail($lockedReservation->inventory_id);
            $quantity = (int) $lockedReservation->quantity;
            if ($inventory->quantity_reserved < $quantity) {
                throw ValidationException::withMessages([
                    'inventory' => 'Reserved stock is lower than this reservation quantity.',
                ]);
            }

            $oldValues = [
                'quantity_on_hand' => $inventory->quantity_on_hand,
                'quantity_reserved' => $inventory->quantity_reserved,
                'version' => $inventory->version,
                'reservation_status' => $lockedReservation->status->value,
            ];
            $quantityOnHand = $inventory->quantity_on_hand;
            $quantityReserved = $inventory->quantity_reserved - $quantity;

            if ($targetStatus === InventoryReservationStatus::Fulfilled) {
                if ($quantityOnHand < $quantity) {
                    throw ValidationException::withMessages([
                        'inventory' => 'On-hand stock is lower than the reserved quantity.',
                    ]);
                }

                $quantityOnHand -= $quantity;
            }

            $inventory->update([
                'quantity_on_hand' => $quantityOnHand,
                'quantity_reserved' => $quantityReserved,
                'version' => $inventory->version + 1,
            ]);

            $lockedReservation->update([
                'status' => $targetStatus,
                'fulfilled_at' => $targetStatus === InventoryReservationStatus::Fulfilled ? now() : null,
                'released_at' => in_array($targetStatus, [InventoryReservationStatus::Released, InventoryReservationStatus::Expired], true) ? now() : null,
            ]);

            if ($targetStatus === InventoryReservationStatus::Fulfilled) {
                StockMovement::query()->create([
                    'inventory_id' => $inventory->getKey(),
                    'product_variant_id' => $inventory->product_variant_id,
                    'store_id' => $inventory->store_id,
                    'actor_id' => $actor?->getKey(),
                    'movement_type' => StockMovementType::Sale,
                    'quantity_change' => -$quantity,
                    'quantity_before' => $oldValues['quantity_on_hand'],
                    'quantity_after' => $quantityOnHand,
                    'reason_code' => 'online_order_fulfilled',
                    'note' => 'Stock fulfilled from inventory reservation '.$lockedReservation->getKey().'.',
                    'occurred_at' => now(),
                ]);
            }

            AuditLog::record(
                'inventory.reservation.'.strtolower($targetStatus->value),
                $actor,
                $inventory,
                $oldValues,
                [
                    'quantity_on_hand' => $inventory->quantity_on_hand,
                    'quantity_reserved' => $inventory->quantity_reserved,
                    'version' => $inventory->version,
                    'reservation_id' => $lockedReservation->getKey(),
                    'reservation_status' => $targetStatus->value,
                ],
            );

            return $lockedReservation->refresh();
        });
    }
}
