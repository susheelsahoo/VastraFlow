<?php

namespace App\Actions\Customers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateCustomer
{
    /** @param array<string, mixed> $attributes */
    public function handle(array $attributes, User $actor, Request $request): Customer
    {
        return DB::transaction(function () use ($attributes, $actor, $request): Customer {
            $addresses = $attributes['addresses'] ?? [];
            $customer = Customer::query()->create(Arr::except($attributes, 'addresses'));

            if ($addresses !== []) {
                $customer->addresses()->createMany($addresses);
            }

            AuditLog::record(
                event: 'customer.created',
                actor: $actor,
                auditable: $customer,
                newValues: [
                    'is_active' => $customer->is_active,
                    'address_count' => count($addresses),
                ],
                request: $request,
            );

            return $customer->load('addresses');
        });
    }
}
