<?php

namespace Database\Factories;

use App\Models\WebsiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebsiteSetting>
 */
class WebsiteSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'singleton_key' => WebsiteSetting::SINGLETON_KEY,
            'business_name' => 'Gurniwaz Boutique',
            'logo_path' => null,
            'legal_name' => 'CMR Clothing Private Limited',
            'contact_email' => fake()->companyEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'website_url' => fake()->url(),
            'address_line_1' => fake()->streetAddress(),
            'address_line_2' => null,
            'city' => fake()->city(),
            'state' => fake()->state(),
            'postal_code' => fake()->postcode(),
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'default_low_stock_threshold' => 5,
            'prices_include_gst' => true,
            'default_order_status' => WebsiteSetting::DEFAULT_ORDER_STATUS,
            'reserve_stock_on_order' => true,
            'deduct_stock_on_fulfilment' => true,
            'release_stock_on_cancellation' => true,
            'meta_title' => 'Gurniwaz Boutique',
            'meta_description' => fake()->sentence(),
        ];
    }
}
