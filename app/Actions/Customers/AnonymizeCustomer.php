<?php

namespace App\Actions\Customers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnonymizeCustomer
{
    public function handle(Customer $customer, ?User $actor, Request $request): Customer
    {
        return DB::transaction(function () use ($customer, $actor, $request): Customer {
            $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->getKey());

            if ($lockedCustomer->isAnonymized()) {
                return $lockedCustomer;
            }

            $previousEmail = $lockedCustomer->email;
            $deletedAddresses = $lockedCustomer->addresses()->count();

            $lockedCustomer->addresses()->delete();
            DB::table('orders')
                ->where('customer_id', $lockedCustomer->getKey())
                ->update(['customer_phone' => null]);

            if ($previousEmail !== null) {
                DB::table('customer_password_reset_tokens')
                    ->where('email', $previousEmail)
                    ->delete();
            }

            $lockedCustomer->forceFill([
                'first_name' => 'Anonymized',
                'last_name' => 'Customer',
                'email' => null,
                'phone' => null,
                'password' => null,
                'remember_token' => null,
                'email_verified_at' => null,
                'is_active' => false,
                'anonymized_at' => now(),
            ])->save();

            AuditLog::record(
                event: 'customer.anonymized',
                actor: $actor,
                auditable: $lockedCustomer,
                newValues: [
                    'anonymized' => true,
                    'deleted_address_count' => $deletedAddresses,
                    'initiated_by_staff' => $actor instanceof User,
                ],
                request: $request,
            );

            return $lockedCustomer;
        });
    }
}
