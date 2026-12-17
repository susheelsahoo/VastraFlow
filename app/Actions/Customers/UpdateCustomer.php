<?php

namespace App\Actions\Customers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateCustomer
{
    /** @param array<string, mixed> $attributes */
    public function handle(Customer $customer, array $attributes, User $actor, Request $request): Customer
    {
        return DB::transaction(function () use ($customer, $attributes, $actor, $request): Customer {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->getKey());
            $profile = Arr::except($attributes, 'addresses');
            $trackedFields = ['first_name', 'last_name', 'email', 'phone', 'is_active'];
            $changedFields = collect($trackedFields)
                ->filter(fn (string $field): bool => $customer->getAttribute($field) !== $profile[$field])
                ->values()
                ->all();
            $oldActiveStatus = $customer->is_active;

            $customer->update($profile);

            if (array_key_exists('addresses', $attributes)) {
                $customer->addresses()->update([
                    'is_default_billing' => false,
                    'is_default_shipping' => false,
                ]);

                foreach ($attributes['addresses'] as $addressAttributes) {
                    $addressId = Arr::pull($addressAttributes, 'id');

                    if ($addressId) {
                        $customer->addresses()->whereKey($addressId)->firstOrFail()->update($addressAttributes);
                    } else {
                        $customer->addresses()->create($addressAttributes);
                    }
                }

                $changedFields[] = 'addresses';
            }

            $customer->load('addresses');

            AuditLog::record(
                event: 'customer.updated',
                actor: $actor,
                auditable: $customer,
                oldValues: ['is_active' => $oldActiveStatus],
                newValues: [
                    'is_active' => $customer->is_active,
                    'changed_fields' => array_values(array_unique($changedFields)),
                    'address_ids' => $customer->addresses->pluck('id')->all(),
                    'address_count' => $customer->addresses->count(),
                ],
                request: $request,
            );

            return $customer;
        });
    }
}
