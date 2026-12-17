<?php

namespace App\Models;

use App\Enums\ProductImportBatchStatus;
use Database\Factories\ProductImportBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['created_by', 'original_filename', 'file_path', 'status', 'product_count', 'variant_count', 'preview_data', 'committed_at', 'discarded_at'])]
class ProductImportBatch extends Model
{
    /** @use HasFactory<ProductImportBatchFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'product_import_batch_id');
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ProductImportBatchStatus::class,
            'preview_data' => 'array',
            'committed_at' => 'datetime',
            'discarded_at' => 'datetime',
        ];
    }
}
