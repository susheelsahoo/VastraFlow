<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantityBefore = fake()->numberBetween(0, 50);
        $quantityChange = fake()->numberBetween(1, 20);

        return [
            'inventory_id' => Inventory::factory(),
            'product_variant_id' => fn (array $attributes) => Inventory::query()->findOrFail($attributes['inventory_id'])->product_variant_id,
            'store_id' => fn (array $attributes) => Inventory::query()->findOrFail($attributes['inventory_id'])->store_id,
            'actor_id' => User::factory()->inventoryManager(),
            'movement_type' => StockMovementType::Adjustment,
            'quantity_change' => $quantityChange,
            'quantity_before' => $quantityBefore,
            'quantity_after' => $quantityBefore + $quantityChange,
            'reason_code' => 'factory_adjustment',
            'note' => fake()->sentence(),
            'occurred_at' => now(),
        ];
    }
}
