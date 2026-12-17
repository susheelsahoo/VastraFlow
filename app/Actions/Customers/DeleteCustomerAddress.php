<?php

namespace App\Actions\Customers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeleteCustomerAddress
{
    public function handle(Customer $customer, CustomerAddress $address, Request $request): void
    {
        DB::transaction(function () use ($customer, $address, $request): void {
            $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->getKey());

            if ($address->customer_id !== $lockedCustomer->getKey()) {
                abort(404);
            }

            $deletedId = $address->getKey();
            $address->delete();

            AuditLog::record(
                event: 'customer_account.address_deleted',
                auditable: $lockedCustomer,
                newValues: [
                    'deleted_address_id' => $deletedId,
                    'address_count' => $lockedCustomer->addresses()->count(),
                ],
                request: $request,
            );
        });
    }
}
