<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('who can see an employee', function (Closure $viewer, bool $canSee) {
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create();

    expect($viewer($administrator)->can('viewEmployee', $employee))->toBe($canSee);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), true],
    'managing administrator' => [fn (User $administrator) => $administrator, true],
    'another administrator' => [fn () => User::factory()->admin()->create(), false],
    'the employee' => [fn () => User::factory()->employee()->create(), false],
]);

test('who can manage employee and administrator accounts', function (Closure $actor, array $abilities) {
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create();
    $user = $actor($administrator);

    expect([
        'create employees' => $user->can('createEmployee', User::class),
        'edit employees' => $user->can('updateEmployee', $employee),
        'delete employees' => $user->can('deleteEmployee', $employee),
        'list administrators' => $user->can('viewAnyAdministrators', User::class),
        'create administrators' => $user->can('createAdministrator', User::class),
        'edit administrators' => $user->can('updateAdministrator', $administrator),
    ])->toBe($abilities);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), [
        'create employees' => true, 'edit employees' => true, 'delete employees' => true,
        'list administrators' => true, 'create administrators' => true, 'edit administrators' => true,
    ]],
    'managing administrator' => [fn (User $administrator) => $administrator, [
        'create employees' => true, 'edit employees' => true, 'delete employees' => false,
        'list administrators' => false, 'create administrators' => false, 'edit administrators' => false,
    ]],
    'another administrator' => [fn () => User::factory()->admin()->create(), [
        'create employees' => true, 'edit employees' => false, 'delete employees' => false,
        'list administrators' => false, 'create administrators' => false, 'edit administrators' => false,
    ]],
    'employee' => [fn () => User::factory()->employee()->create(), [
        'create employees' => false, 'edit employees' => false, 'delete employees' => false,
        'list administrators' => false, 'create administrators' => false, 'edit administrators' => false,
    ]],
]);

test('nobody can manage a super administrator account from the web', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $otherSuperAdmin = User::factory()->superAdmin()->create();

    expect($superAdmin->can('updateAdministrator', $otherSuperAdmin))->toBeFalse()
        ->and($superAdmin->can('updateEmployee', $otherSuperAdmin))->toBeFalse()
        ->and($superAdmin->can('deleteEmployee', $otherSuperAdmin))->toBeFalse();
});
