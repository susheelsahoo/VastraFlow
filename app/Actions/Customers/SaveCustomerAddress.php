<?php

namespace App\Actions\Customers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveCustomerAddress
{
    /** @param array<string, mixed> $attributes */
    public function handle(
        Customer $customer,
        array $attributes,
        Request $request,
        ?CustomerAddress $address = null,
    ): CustomerAddress {
        return DB::transaction(function () use ($customer, $attributes, $request, $address): CustomerAddress {
            $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->getKey());

            if ($address === null && $lockedCustomer->addresses()->count() >= 10) {
                throw ValidationException::withMessages([
                    'label' => 'You can save a maximum of 10 addresses on your account.',
                ]);
            }

            if ($address !== null && $address->customer_id !== $lockedCustomer->getKey()) {
                abort(404);
            }

            if ($attributes['is_default_billing']) {
                $lockedCustomer->addresses()->update(['is_default_billing' => false]);
            }

            if ($attributes['is_default_shipping']) {
                $lockedCustomer->addresses()->update(['is_default_shipping' => false]);
            }

            if ($address !== null) {
                $address->update($attributes);
                $saved = $address->refresh();
            } else {
                $saved = $lockedCustomer->addresses()->create($attributes);
            }

            AuditLog::record(
                event: 'customer_account.address_saved',
                auditable: $lockedCustomer,
                newValues: [
                    'address_id' => $saved->getKey(),
                    'address_count' => $lockedCustomer->addresses()->count(),
                ],
                request: $request,
            );

            return $saved;
        });
    }
}
