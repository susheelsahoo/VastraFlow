<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+91 ##########'),
            'password' => null,
            'email_verified_at' => null,
            'is_active' => true,
            'is_guest' => false,
            'anonymized_at' => null,
        ];
    }

    public function registered(string $password = 'Password123456'): static
    {
        return $this->state(fn (array $attributes): array => [
            'password' => $password,
            'email_verified_at' => now(),
            'is_active' => true,
            'is_guest' => false,
            'anonymized_at' => null,
        ]);
    }

    public function guest(): static
    {
        return $this->state(fn (array $attributes): array => [
            'password' => null,
            'email_verified_at' => null,
            'is_active' => true,
            'is_guest' => true,
            'anonymized_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }

    public function anonymized(): static
    {
        return $this->state(fn (array $attributes): array => [
            'first_name' => 'Anonymized',
            'last_name' => 'Customer',
            'email' => null,
            'phone' => null,
            'password' => null,
            'remember_token' => null,
            'is_active' => false,
            'anonymized_at' => now(),
        ]);
    }
}
