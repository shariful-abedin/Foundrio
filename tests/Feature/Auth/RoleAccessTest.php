<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

// Only staff have accounts, so every signed-in page sends guests to /admin/login; see AdminAuthenticationTest.
it('redirects guests to the staff sign-in page', function (string $routeName) {
    $response = $this->get(route($routeName));

    $response->assertRedirect(route('admin.login'));
})->with(['dashboard', 'password.change']);

it('redirects guests on staff pages to the staff sign-in page', function (string $path) {
    $response = $this->get($path);

    $response->assertRedirect(route('admin.login'));
})->with(['/employee', '/employee/dashboard', '/employee/tasks', '/workspace/profile', '/workspace/notifications']);

it('no longer has an area for the retired User role', function (string $path) {
    expect(Route::has('account.dashboard'))->toBeFalse();

    $this->get($path)->assertNotFound();
    $this->actingAs(User::factory()->employee()->create())->get($path)->assertNotFound();
})->with(['/account', '/account/settings']);

it('shows each role the welcome page of its own area', function (User $user, string $routeName, string $areaName) {
    $response = $this->actingAs($user)->get(route($routeName));

    $response->assertOk();
    $response->assertSeeText($areaName);
    $response->assertSeeText("Welcome, {$user->name}");
    $response->assertSeeText($user->role->label());
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), 'admin.dashboard', 'Super Admin'],
    'administrator' => [fn () => User::factory()->admin()->create(), 'admin.dashboard', 'Administration'],
    'employee' => [fn () => User::factory()->employee()->create(), 'employee.dashboard', 'Employee workspace'],
]);

it('sends each role from the role-neutral dashboard link to its own dashboard', function (User $user, string $routeName) {
    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route($routeName));
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), 'super-admin.dashboard'],
    'administrator' => [fn () => User::factory()->admin()->create(), 'admin.dashboard'],
    'employee' => [fn () => User::factory()->employee()->create(), 'employee.dashboard'],
]);

it('forbids a role from entering another role\'s area', function (User $user, string $routeName) {
    $response = $this->actingAs($user)->get(route($routeName));

    $response->assertForbidden();
})->with([
    'employee in the admin area' => [fn () => User::factory()->employee()->create(), 'admin.dashboard'],
    'super administrator in the employee area' => [fn () => User::factory()->superAdmin()->create(), 'employee.dashboard'],
    'administrator in the employee area' => [fn () => User::factory()->admin()->create(), 'employee.dashboard'],
]);

it('signs out a leftover session of an account with the retired User role, wherever it goes', function (string $routeName) {
    $user = User::factory()->create(['role' => UserRole::User]);

    $response = $this->actingAs($user)->get(route($routeName));

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'This account cannot sign in. Please contact an administrator.']);
    $this->assertGuest();
})->with(['admin.dashboard', 'employee.dashboard', 'workspace.profile.show', 'dashboard', 'home']);

it('sends an account that still has its temporary password to the password change page', function (User $user, string $routeName) {
    $response = $this->actingAs($user)->get(route($routeName));

    $response->assertRedirect(route('password.change'));
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->withTemporaryPassword()->create(), 'admin.dashboard'],
    'administrator' => [fn () => User::factory()->admin()->withTemporaryPassword()->create(), 'admin.dashboard'],
    'employee' => [fn () => User::factory()->employee()->withTemporaryPassword()->create(), 'employee.dashboard'],
]);

it('signs out a deactivated account on its next request', function () {
    $user = User::factory()->employee()->inactive()->create();

    $response = $this->actingAs($user)->get(route('employee.dashboard'));

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'Your account is not active. Please contact an administrator.']);
    $this->assertGuest();
});

it('escapes the user name on the welcome page', function () {
    $user = User::factory()->employee()->create(['name' => '<script>alert("x")</script> Jane']);

    $response = $this->actingAs($user)->get(route('employee.dashboard'));

    $response->assertOk();
    $response->assertDontSee('<script>alert("x")</script>', escape: false);
    $response->assertSee('&lt;script&gt;', escape: false);
});
