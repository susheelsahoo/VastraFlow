<?php

namespace App\Actions\Customers;

use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResolveCheckoutCustomer
{
    public function __construct(private readonly SaveCustomerAddress $saveCustomerAddress) {}

    /** @param array<string, mixed> $validated */
    public function handle(?Customer $authenticatedCustomer, array $validated, Request $request): Customer
    {
        return DB::transaction(function () use ($authenticatedCustomer, $validated, $request): Customer {
            $phone = filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null;

            if ($authenticatedCustomer instanceof Customer && $authenticatedCustomer->canAuthenticate()) {
                if ($phone !== null && ! filled($authenticatedCustomer->phone)) {
                    $authenticatedCustomer->forceFill(['phone' => $phone])->save();
                }

                if (! empty($validated['save_address']) && $authenticatedCustomer->addresses()->count() < 10) {
                    $this->saveCustomerAddress->handle($authenticatedCustomer, [
                        'label' => 'Checkout',
                        'recipient_name' => trim($validated['first_name'].' '.$validated['last_name']),
                        'phone' => $phone ?: $authenticatedCustomer->phone,
                        'address_line_1' => $validated['address'],
                        'address_line_2' => null,
                        'city' => $validated['city'],
                        'state' => $validated['city'],
                        'postal_code' => $validated['postal_code'],
                        'country' => 'India',
                        'is_default_billing' => false,
                        'is_default_shipping' => false,
                    ], $request);
                }

                return $authenticatedCustomer;
            }

            $email = filled($validated['email'] ?? null)
                ? mb_strtolower(trim((string) $validated['email']))
                : null;

            $existing = null;
            if ($email !== null) {
                $existing = Customer::query()
                    ->where('email', $email)
                    ->lockForUpdate()
                    ->first();
            } elseif ($phone !== null) {
                $existing = Customer::query()
                    ->where('phone', $phone)
                    ->lockForUpdate()
                    ->first();
            }

            if ($existing instanceof Customer && ! $existing->isAnonymized()) {
                if ($phone !== null && ! filled($existing->phone)) {
                    $existing->forceFill(['phone' => $phone])->save();
                }

                return $existing;
            }

            $guest = new Customer([
                'first_name' => trim((string) $validated['first_name']),
                'last_name' => trim((string) $validated['last_name']),
                'email' => $email,
                'phone' => $phone,
                'is_active' => true,
            ]);
            $guest->forceFill([
                'is_guest' => true,
            ])->save();

            AuditLog::record(
                event: 'customer.guest_created',
                auditable: $guest,
                newValues: ['is_guest' => true],
                request: $request,
            );

            return $guest;
        });
    }
}
