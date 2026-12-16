<?php

use App\Models\Customer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders') || Schema::hasColumn('orders', 'customer_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignIdFor(Customer::class)
                ->nullable()
                ->after('store_id')
                ->constrained()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'customer_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignIdFor(Customer::class);
        });
    }
};
