<?php

namespace App\Actions\Customers;

use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UpdateCustomerProfile
{
    /** @param array{first_name: string, last_name: string, email: string, phone: ?string} $attributes */
    public function handle(Customer $customer, array $attributes, Request $request): Customer
    {
        return DB::transaction(function () use ($customer, $attributes, $request): Customer {
            $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->getKey());
            $trackedFields = ['first_name', 'last_name', 'email', 'phone'];
            $changedFields = collect($trackedFields)
                ->filter(fn (string $field): bool => $lockedCustomer->getAttribute($field) !== ($attributes[$field] ?? null))
                ->values()
                ->all();

            $lockedCustomer->update([
                'first_name' => $attributes['first_name'],
                'last_name' => $attributes['last_name'],
                'email' => $attributes['email'],
                'phone' => $attributes['phone'],
            ]);

            if ($changedFields !== []) {
                AuditLog::record(
                    event: 'customer_account.profile_updated',
                    auditable: $lockedCustomer,
                    newValues: ['changed_fields' => $changedFields],
                    request: $request,
                );
            }

            return $lockedCustomer;
        });
    }
}
