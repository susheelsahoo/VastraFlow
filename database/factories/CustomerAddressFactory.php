<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAddress>
 */
class CustomerAddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'label' => fake()->randomElement(['Home', 'Office']),
            'recipient_name' => fake()->name(),
            'phone' => fake()->numerify('+91 ##########'),
            'address_line_1' => fake()->streetAddress(),
            'address_line_2' => fake()->optional()->secondaryAddress(),
            'city' => fake()->city(),
            'state' => fake()->state(),
            'postal_code' => fake()->postcode(),
            'country' => 'India',
            'is_default_billing' => false,
            'is_default_shipping' => false,
        ];
    }

    public function defaultBilling(): static
    {
        return $this->state(fn (array $attributes): array => ['is_default_billing' => true]);
    }

    public function defaultShipping(): static
    {
        return $this->state(fn (array $attributes): array => ['is_default_shipping' => true]);
    }
}
