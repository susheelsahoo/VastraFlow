<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            if (! Schema::hasColumn('customers', 'password')) {
                $table->string('password')->nullable();
            }

            if (! Schema::hasColumn('customers', 'remember_token')) {
                $table->rememberToken();
            }

            if (! Schema::hasColumn('customers', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable();
            }

            if (! Schema::hasColumn('customers', 'is_guest')) {
                $table->boolean('is_guest')->default(false)->index();
            }

            if (! Schema::hasColumn('customers', 'anonymized_at')) {
                $table->timestamp('anonymized_at')->nullable()->index();
            }
        });

        if (! Schema::hasTable('customer_password_reset_tokens')) {
            Schema::create('customer_password_reset_tokens', function (Blueprint $table): void {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_password_reset_tokens');

        if (! Schema::hasTable('customers')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            foreach (['is_guest', 'anonymized_at'] as $indexedColumn) {
                if (Schema::hasColumn('customers', $indexedColumn)) {
                    $table->dropIndex([$indexedColumn]);
                }
            }

            $columns = array_values(array_filter(
                ['password', 'remember_token', 'email_verified_at', 'is_guest', 'anonymized_at'],
                fn (string $column): bool => Schema::hasColumn('customers', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
