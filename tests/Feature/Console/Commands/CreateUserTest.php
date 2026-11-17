<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('creates an active account with the given role and a hashed password', function () {
    $this->artisan('user:create', ['--name' => 'Jane Doe', '--email' => 'Jane@Example.com', '--role' => 'admin'])
        ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
        ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
        ->expectsOutputToContain('Created Administrator account for [jane@example.com].')
        ->assertSuccessful();

    $user = User::query()->where('email', 'jane@example.com')->sole();
    expect($user->role)->toBe(UserRole::Admin)
        ->and($user->is_active)->toBeTrue()
        ->and($user->mustChangePassword())->toBeFalse()
        ->and($user->password)->not->toBe('Str0ng!Passw0rd#')
        ->and(Hash::check('Str0ng!Passw0rd#', $user->password))->toBeTrue();
});

it('makes the user choose a new password at first sign-in when the password is temporary', function () {
    $this->artisan('user:create', ['--name' => 'Sam Lee', '--email' => 'sam@example.com', '--role' => 'employee', '--temporary-password' => true])
        ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
        ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
        ->assertSuccessful();

    expect(User::query()->where('email', 'sam@example.com')->sole()->mustChangePassword())->toBeTrue();
});

it('refuses a password that does not meet the password policy', function () {
    $this->artisan('user:create', ['--name' => 'Jane Doe', '--email' => 'jane@example.com'])
        ->expectsQuestion('Password', 'weak')
        ->expectsQuestion('Confirm password', 'weak')
        ->expectsOutputToContain('The password field must be at least 12 characters.')
        ->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

it('refuses an email address that is already registered', function () {
    User::factory()->create(['email' => 'jane@example.com']);

    $this->artisan('user:create', ['--name' => 'Jane Doe', '--email' => 'jane@example.com'])
        ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
        ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
        ->expectsOutputToContain('The email has already been taken.')
        ->assertFailed();

    $this->assertDatabaseCount('users', 1);
});

it('refuses an unknown role', function () {
    $this->artisan('user:create', ['--name' => 'Jane Doe', '--email' => 'jane@example.com', '--role' => 'superuser'])
        ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
        ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
        ->expectsOutputToContain('The selected role is invalid.')
        ->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

it('refuses the retired user role', function () {
    $this->artisan('user:create', ['--name' => 'Jane Doe', '--email' => 'jane@example.com', '--role' => 'user'])
        ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
        ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
        ->expectsOutputToContain('The selected role is invalid.')
        ->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

it('creates an employee when no role is given', function () {
    $this->artisan('user:create', ['--name' => 'Sam Lee', '--email' => 'sam@example.com'])
        ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
        ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
        ->expectsOutputToContain('Created Employee account for [sam@example.com].')
        ->assertSuccessful();

    expect(User::query()->where('email', 'sam@example.com')->sole()->role)->toBe(UserRole::Employee);
});

it('creates the first super administrator from the command line', function () {
    $this->artisan('user:create', ['--name' => 'Farhana Kabir', '--email' => 'owner@example.com', '--role' => 'super_admin'])
        ->expectsQuestion('Password', 'Str0ng!Passw0rd#')
        ->expectsQuestion('Confirm password', 'Str0ng!Passw0rd#')
        ->expectsOutputToContain('Created Super Admin account for [owner@example.com].')
        ->assertSuccessful();

    expect(User::query()->where('email', 'owner@example.com')->sole()->role)->toBe(UserRole::SuperAdmin);
});
