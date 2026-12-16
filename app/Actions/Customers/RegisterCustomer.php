<?php

namespace App\Actions\Customers;

use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegisterCustomer
{
    /** @param array{first_name: string, last_name: string, email: string, phone: ?string, password: string} $attributes */
    public function handle(array $attributes, Request $request): Customer
    {
        return DB::transaction(function () use ($attributes, $request): Customer {
            $existing = Customer::query()
                ->where('email', $attributes['email'])
                ->lockForUpdate()
                ->first();

            $upgradedFromGuest = false;

            if ($existing instanceof Customer && $existing->is_guest && $existing->is_active && ! $existing->isAnonymized()) {
                $existing->fill([
                    'first_name' => $attributes['first_name'],
                    'last_name' => $attributes['last_name'],
                    'phone' => $attributes['phone'],
                    'is_active' => true,
                ]);
                $existing->forceFill([
                    'password' => $attributes['password'],
                    'is_guest' => false,
                    'email_verified_at' => now(),
                ])->save();

                $customer = $existing;
                $upgradedFromGuest = true;
            } else {
                $customer = new Customer([
                    'first_name' => $attributes['first_name'],
                    'last_name' => $attributes['last_name'],
                    'email' => $attributes['email'],
                    'phone' => $attributes['phone'],
                    'is_active' => true,
                ]);
                $customer->forceFill([
                    'password' => $attributes['password'],
                    'is_guest' => false,
                    'email_verified_at' => now(),
                ])->save();
            }

            AuditLog::record(
                event: 'customer_account.registered',
                auditable: $customer,
                newValues: [
                    'is_active' => $customer->is_active,
                    'upgraded_from_guest' => $upgradedFromGuest,
                ],
                request: $request,
            );

            return $customer;
        });
    }
}
