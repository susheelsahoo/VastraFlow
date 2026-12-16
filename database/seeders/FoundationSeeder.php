<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;

class FoundationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Store::query()->upsert([
            ['code' => Store::STORE_ONE_CODE, 'name' => 'Store Noida', 'is_active' => true],
            ['code' => Store::STORE_TWO_CODE, 'name' => 'Store Panjab', 'is_active' => true],
        ], ['code'], ['name', 'is_active']);

        WebsiteSetting::query()->firstOrCreate(
            ['singleton_key' => WebsiteSetting::SINGLETON_KEY],
            WebsiteSetting::defaults(),
        );
    }
}
