<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('password')->nullable()->after('phone');
            $table->rememberToken()->after('password');
            $table->timestamp('email_verified_at')->nullable()->after('remember_token');
            $table->boolean('is_guest')->default(false)->index()->after('is_active');
            $table->timestamp('anonymized_at')->nullable()->index()->after('is_guest');
        });

        Schema::create('customer_password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_password_reset_tokens');

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropIndex(['is_guest']);
            $table->dropIndex(['anonymized_at']);
            $table->dropColumn([
                'password',
                'remember_token',
                'email_verified_at',
                'is_guest',
                'anonymized_at',
            ]);
        });
    }
};
