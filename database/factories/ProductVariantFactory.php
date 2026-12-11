<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('GNB-###-???')),
            'barcode' => fake()->unique()->numerify('890##########'),
            'size' => fake()->randomElement(['XS', 'S', 'M', 'L', 'XL']),
            'colour' => fake()->safeColorName(),
            'is_active' => true,
        ];
    }
}
