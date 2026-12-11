<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('website_settings', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('business_name');
            $table->boolean('prices_include_gst')->default(true)->after('default_low_stock_threshold');
            $table->string('default_order_status', 32)->default('pending')->after('prices_include_gst');
            $table->boolean('reserve_stock_on_order')->default(true)->after('default_order_status');
            $table->boolean('deduct_stock_on_fulfilment')->default(true)->after('reserve_stock_on_order');
            $table->boolean('release_stock_on_cancellation')->default(true)->after('deduct_stock_on_fulfilment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('website_settings', function (Blueprint $table) {
            $table->dropColumn([
                'logo_path',
                'prices_include_gst',
                'default_order_status',
                'reserve_stock_on_order',
                'deduct_stock_on_fulfilment',
                'release_stock_on_cancellation',
            ]);
        });
    }
};
