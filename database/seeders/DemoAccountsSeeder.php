<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $storeOne = Store::query()->where('code', Store::STORE_ONE_CODE)->firstOrFail();
        $storeTwo = Store::query()->where('code', Store::STORE_TWO_CODE)->firstOrFail();

        $accounts = [
            ['name' => 'Demo Administrator', 'email' => 'admin@gurniwaz.in', 'role' => UserRole::Admin],
            ['name' => 'Inventory Manager 1', 'email' => 'inventory1@gurniwaz.in', 'role' => UserRole::InventoryManager],
            ['name' => 'Inventory Manager 2', 'email' => 'inventory2@gurniwaz.in', 'role' => UserRole::InventoryManager],
            [
                'name' => 'Cashier Store 1',
                'email' => 'cashier1@gurniwaz.in',
                'role' => UserRole::CashierStoreOne,
                'store_id' => $storeOne->getKey(),
            ],
            [
                'name' => 'Cashier Store 2',
                'email' => 'cashier2@gurniwaz.in',
                'role' => UserRole::CashierStoreTwo,
                'store_id' => $storeTwo->getKey(),
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    ...$account,
                    'password' => $account['email'],
                    'is_active' => true,
                ],
            );
        }

        $customerEmail = 'susheelcs24@gmail.com';
        $customer = Customer::query()->firstOrNew(['email' => $customerEmail]);
        $customer->forceFill([
            'first_name' => 'Susheel',
            'last_name' => 'Customer',
            'email' => $customerEmail,
            'phone' => '+91 9000000001',
            'password' => $customerEmail,
            'email_verified_at' => now(),
            'is_active' => true,
            'is_guest' => false,
            'anonymized_at' => null,
        ])->save();
    }
}
