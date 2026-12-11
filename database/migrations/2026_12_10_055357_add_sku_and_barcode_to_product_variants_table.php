<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('sku', 80)->nullable();
            $table->string('barcode', 64)->nullable();
        });

        DB::table('product_variants')
            ->select('id')
            ->orderBy('id')
            ->chunkById(500, function ($variants): void {
                foreach ($variants as $variant) {
                    DB::table('product_variants')
                        ->where('id', $variant->id)
                        ->update([
                            'sku' => 'GNB-'.str_pad((string) $variant->id, 8, '0', STR_PAD_LEFT),
                            'barcode' => 'GUR'.str_pad((string) $variant->id, 12, '0', STR_PAD_LEFT),
                        ]);
                }
            });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('sku', 80)->nullable(false)->change();
            $table->string('barcode', 64)->nullable(false)->change();
            $table->unique('sku');
            $table->unique('barcode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropUnique(['barcode']);
            $table->dropColumn(['sku', 'barcode']);
        });
    }
};
