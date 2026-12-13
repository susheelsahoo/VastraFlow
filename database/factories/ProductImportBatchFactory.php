<?php

namespace Database\Factories;

use App\Enums\ProductImportBatchStatus;
use App\Models\ProductImportBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImportBatch>
 */
class ProductImportBatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'created_by' => User::factory(),
            'original_filename' => 'products.xlsx',
            'file_path' => 'product-imports/'.fake()->uuid().'.xlsx',
            'status' => ProductImportBatchStatus::PendingReview,
            'product_count' => 1,
            'variant_count' => 2,
            'preview_data' => [],
            'committed_at' => null,
            'discarded_at' => null,
        ];
    }
}
