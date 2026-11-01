<?php

use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('who can see, edit and delete a project', function (Closure $actor, bool $canManage, bool $canDelete) {
    $manager = User::factory()->admin()->create();
    $project = Project::factory()->managedBy($manager)->create();
    $user = $actor($manager);

    expect($user->can('view', $project))->toBe($canManage)
        ->and($user->can('update', $project))->toBe($canManage)
        ->and($user->can('delete', $project))->toBe($canDelete);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), true, true],
    'responsible administrator' => [fn (User $manager) => $manager, true, false],
    'another administrator' => [fn () => User::factory()->admin()->create(), false, false],
    'employee' => [fn () => User::factory()->employee()->create(), false, false],
]);

test('only super administrators can see or change the company finances', function (Closure $actor, bool $allowed) {
    $user = $actor();
    $transaction = FinancialTransaction::factory()->create();

    expect($user->can('viewAny', FinancialTransaction::class))->toBe($allowed)
        ->and($user->can('create', FinancialTransaction::class))->toBe($allowed)
        ->and($user->can('delete', $transaction))->toBe($allowed)
        ->and($user->can('view-company-finances'))->toBe($allowed);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), true],
    'administrator' => [fn () => User::factory()->admin()->create(), false],
    'employee' => [fn () => User::factory()->employee()->create(), false],
]);
