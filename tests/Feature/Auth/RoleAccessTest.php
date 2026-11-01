<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to the sign-in page', function (string $routeName) {
    $response = $this->get(route($routeName));

    $response->assertRedirect(route('login'));
})->with(['account.dashboard', 'dashboard', 'password.change']);

// Every staff role signs in at /admin/login; see AdminAuthenticationTest.
it('redirects guests on staff pages to the staff sign-in page', function (string $path) {
    $response = $this->get($path);

    $response->assertRedirect(route('admin.login'));
})->with(['/employee', '/employee/dashboard', '/employee/tasks', '/workspace/profile', '/workspace/notifications']);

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
    'user' => [fn () => User::factory()->create(), 'account.dashboard', 'My account'],
]);

it('sends each role from the role-neutral dashboard link to its own dashboard', function (User $user, string $routeName) {
    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route($routeName));
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), 'admin.dashboard'],
    'administrator' => [fn () => User::factory()->admin()->create(), 'admin.dashboard'],
    'employee' => [fn () => User::factory()->employee()->create(), 'employee.dashboard'],
]);

it('forbids a role from entering another role\'s area', function (User $user, string $routeName) {
    $response = $this->actingAs($user)->get(route($routeName));

    $response->assertForbidden();
})->with([
    'employee in the admin area' => [fn () => User::factory()->employee()->create(), 'admin.dashboard'],
    'user in the admin area' => [fn () => User::factory()->create(), 'admin.dashboard'],
    'super administrator in the employee area' => [fn () => User::factory()->superAdmin()->create(), 'employee.dashboard'],
    'administrator in the employee area' => [fn () => User::factory()->admin()->create(), 'employee.dashboard'],
    'user in the employee area' => [fn () => User::factory()->create(), 'employee.dashboard'],
    'user in the staff workspace' => [fn () => User::factory()->create(), 'workspace.profile.show'],
    'super administrator in the user area' => [fn () => User::factory()->superAdmin()->create(), 'account.dashboard'],
    'administrator in the user area' => [fn () => User::factory()->admin()->create(), 'account.dashboard'],
    'employee in the user area' => [fn () => User::factory()->employee()->create(), 'account.dashboard'],
]);

it('sends an account that still has its temporary password to the password change page', function (User $user, string $routeName) {
    $response = $this->actingAs($user)->get(route($routeName));

    $response->assertRedirect(route('password.change'));
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->withTemporaryPassword()->create(), 'admin.dashboard'],
    'administrator' => [fn () => User::factory()->admin()->withTemporaryPassword()->create(), 'admin.dashboard'],
    'employee' => [fn () => User::factory()->employee()->withTemporaryPassword()->create(), 'employee.dashboard'],
    'user' => [fn () => User::factory()->withTemporaryPassword()->create(), 'account.dashboard'],
]);

it('signs out a deactivated account on its next request', function () {
    $user = User::factory()->inactive()->create();

    $response = $this->actingAs($user)->get(route('account.dashboard'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['email' => 'Your account is not active. Please contact an administrator.']);
    $this->assertGuest();
});

it('escapes the user name on the welcome page', function () {
    $user = User::factory()->create(['name' => '<script>alert("x")</script> Jane']);

    $response = $this->actingAs($user)->get(route('account.dashboard'));

    $response->assertOk();
    $response->assertDontSee('<script>alert("x")</script>', escape: false);
    $response->assertSee('&lt;script&gt;', escape: false);
});
