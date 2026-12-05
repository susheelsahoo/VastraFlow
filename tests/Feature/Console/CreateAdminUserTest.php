<?php

namespace Tests\Feature\Console;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminUserTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_answers_create_an_administrator(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Administrator name', 'CMR Administrator')
            ->expectsQuestion('Administrator email', 'ADMIN@example.com')
            ->expectsQuestion('Password (minimum 12 characters)', 'secure-password')
            ->expectsQuestion('Confirm password', 'secure-password')
            ->expectsOutput('Administrator admin@example.com is ready.')
            ->assertSuccessful();

        $administrator = User::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame('CMR Administrator', $administrator->name);
        $this->assertSame(UserRole::Admin, $administrator->role);
        $this->assertTrue(Hash::check('secure-password', $administrator->password));
    }

    public function test_invalid_answers_do_not_create_an_administrator(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Administrator name', '')
            ->expectsQuestion('Administrator email', 'invalid-email')
            ->expectsQuestion('Password (minimum 12 characters)', 'short')
            ->expectsQuestion('Confirm password', 'different')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
