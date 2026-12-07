<?php

namespace Database\Seeders;

use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;

class WebsiteSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        WebsiteSetting::query()->firstOrCreate(
            ['singleton_key' => WebsiteSetting::SINGLETON_KEY],
            WebsiteSetting::defaults(),
        );
    }
}
