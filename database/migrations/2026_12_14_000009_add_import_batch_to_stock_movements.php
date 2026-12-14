<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('product_import_batch_id')
                ->nullable()
                ->after('actor_id')
                ->constrained('product_import_batches')
                ->restrictOnDelete();

            $table->index(['product_import_batch_id', 'movement_type', 'occurred_at'], 'stock_movements_import_batch_type_time_index');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_movements_import_batch_type_time_index');
            $table->dropConstrainedForeignId('product_import_batch_id');
        });
    }
};
