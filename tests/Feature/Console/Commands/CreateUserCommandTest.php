<?php

/*
 * Tests for App\Console\Commands\CreateUser (php artisan user:create): asking
 * for missing details, cleaning the email address and refusing invalid input
 * (Phase 2, Group 3). Accounts are only ever created in the in-memory test
 * database.
 *
 * Run: php artisan test tests/Feature/Console/Commands/CreateUserCommandTest.php
 */

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('CreateUser::handle', function () {
    // Expected: without --name and --email the command asks for both, then creates an active employee with those details.
    it('asks for the name and email address when they are not given as options', function () {
        $this->artisan('user:create')
            ->expectsQuestion('Full name', 'Nusrat Jahan')
            ->expectsQuestion('Email address', 'nusrat@foundrio.test')
            ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
            ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
            ->expectsOutputToContain('Created Employee account for [nusrat@foundrio.test].')
            ->assertSuccessful();

        $user = User::query()->sole();
        expect($user->name)->toBe('Nusrat Jahan')
            ->and($user->email)->toBe('nusrat@foundrio.test')
            ->and($user->role)->toBe(UserRole::Employee)
            ->and($user->is_active)->toBeTrue();
    });

    // Expected: an email typed as "  Rafi@Foundrio.TEST  " is stored as "rafi@foundrio.test".
    it('removes surrounding spaces from the email address and stores it in lower case', function () {
        $this->artisan('user:create', ['--name' => 'Rafi Ahmed', '--email' => '  Rafi@Foundrio.TEST  ', '--role' => 'admin'])
            ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
            ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
            ->assertSuccessful();

        expect(User::query()->sole()->email)->toBe('rafi@foundrio.test');
    });

    // Expected: an existing address typed in another case and with spaces is still "already taken" and no second account is created.
    it('treats an existing address typed differently as already taken', function () {
        User::factory()->create(['email' => 'rafi@foundrio.test']);

        $this->artisan('user:create', ['--name' => 'Rafi Ahmed', '--email' => ' RAFI@foundrio.test'])
            ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
            ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
            ->expectsOutputToContain('The email has already been taken.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    });

    // Expected: a confirmation that differs from the password is refused ("does not match") and no account is created.
    it('refuses a password confirmation that does not match', function () {
        $this->artisan('user:create', ['--name' => 'Rafi Ahmed', '--email' => 'rafi@foundrio.test'])
            ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
            ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd$')
            ->expectsOutputToContain('The password field confirmation does not match.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    });

    // Expected: "rafi-at-foundrio" is refused as an invalid email address and no account is created.
    it('refuses an email address that is not valid', function () {
        $this->artisan('user:create', ['--name' => 'Rafi Ahmed', '--email' => 'rafi-at-foundrio'])
            ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
            ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
            ->expectsOutputToContain('The email field must be a valid email address.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    });

    // Expected: a 256-character name is refused ("must not be greater than 255 characters") and no account is created.
    it('refuses a name longer than 255 characters', function () {
        $this->artisan('user:create', ['--name' => str_repeat('a', 256), '--email' => 'rafi@foundrio.test'])
            ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
            ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
            ->expectsOutputToContain('The name field must not be greater than 255 characters.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    });
});
