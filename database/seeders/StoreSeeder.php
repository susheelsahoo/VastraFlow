<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Store::query()->upsert([
            ['code' => Store::STORE_ONE_CODE, 'name' => 'Store 1', 'is_active' => true],
            ['code' => Store::STORE_TWO_CODE, 'name' => 'Store 2', 'is_active' => true],
        ], ['code'], ['name', 'is_active']);
    }
}
