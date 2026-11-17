<?php

/*
 * Tests for App\Services\Auth\RealAuthenticationService: the Proxy pattern's real
 * subject, which checks the email and password.
 *
 * Run: php artisan test tests/Feature/Services/Auth/RealAuthenticationServiceTest.php
 */

use App\Models\User;
use App\Services\Auth\RealAuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * Ask the real service to check the given credentials.
 */
function realSignIn(string $email, string $password): ?User
{
    return (new RealAuthenticationService)->authenticate(Request::create('/admin/login', 'POST', ['email' => $email, 'password' => $password]));
}

describe('RealAuthenticationService::authenticate', function () {
    // Expected: "Jane@Example.COM" with the right password returns the account.
    it('returns the staff account for the right password, however the email is capitalised', function () {
        $employee = User::factory()->employee()->create(['email' => 'jane@example.com']);

        expect(realSignIn('Jane@Example.COM', 'password')?->is($employee))->toBeTrue();
    });

    // Expected: null in both cases.
    it('returns nothing for a wrong password or an unknown email', function () {
        User::factory()->employee()->create(['email' => 'jane@example.com']);

        expect(realSignIn('jane@example.com', 'wrong-password'))->toBeNull()
            ->and(realSignIn('nobody@example.com', 'password'))->toBeNull();
    });

    // Expected: null in both cases.
    it('returns nothing for a deactivated account or one without a staff role, even with the right password', function () {
        $deactivated = User::factory()->admin()->inactive()->create();
        $retired = User::factory()->create();

        expect(realSignIn($deactivated->email, 'password'))->toBeNull()
            ->and(realSignIn($retired->email, 'password'))->toBeNull();
    });

    // Expected: the stored hash is rebuilt with the current cost (4 in tests) and the
    // password still works.
    it('upgrades a password hash made with outdated settings once the password is proven', function () {
        $employee = User::factory()->employee()->create();
        DB::table('users')->where('id', $employee->id)->update(['password' => password_hash('password', PASSWORD_BCRYPT, ['cost' => 5])]);

        realSignIn($employee->email, 'password');

        $stored = DB::table('users')->where('id', $employee->id)->value('password');
        expect(password_get_info($stored)['options']['cost'])->toBe(4)
            ->and(Hash::check('password', $stored))->toBeTrue();
    });
});
