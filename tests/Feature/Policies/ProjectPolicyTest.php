<?php

use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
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

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Policies/ProjectPolicyTest.php --filter="ProjectPolicy::"
 */
describe('ProjectPolicy::viewAny', function () {
    // Expected: true for super admin and admin.
    it('lets both administrator roles open the project list', function (string $role) {
        expect((new ProjectPolicy)->viewAny(User::factory()->{$role}()->make()))->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: false for an employee.
    it('keeps employees out of project management', function () {
        expect((new ProjectPolicy)->viewAny(User::factory()->employee()->make()))->toBeFalse();
    });
});

describe('ProjectPolicy::view', function () {
    // Expected: allowed for both.
    it('allows the super administrator and the responsible administrator', function () {
        $manager = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($manager)->create();

        expect((new ProjectPolicy)->view(User::factory()->superAdmin()->create(), $project)->allowed())->toBeTrue()
            ->and((new ProjectPolicy)->view($manager, $project)->allowed())->toBeTrue();
    });

    // Expected: denied with status 404, so the project's existence is not revealed.
    it('answers "not found" to another administrator or an employee, revealing nothing', function (string $role) {
        $project = Project::factory()->managedBy(User::factory()->admin()->create())->create();
        $response = (new ProjectPolicy)->view(User::factory()->{$role}()->create(), $project);

        expect($response->denied())->toBeTrue()->and($response->status())->toBe(404);
    })->with(['admin', 'employee']);
});

describe('ProjectPolicy::create', function () {
    // Expected: returns true.
    it('lets both administrator roles create projects', function (string $role) {
        expect((new ProjectPolicy)->create(User::factory()->{$role}()->make()))->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: returns false.
    it('stops an employee creating a project', function () {
        expect((new ProjectPolicy)->create(User::factory()->employee()->make()))->toBeFalse();
    });
});

describe('ProjectPolicy::update', function () {
    // Expected: the policy allows it.
    it('lets the responsible administrator edit the project', function () {
        $manager = User::factory()->admin()->create();

        expect((new ProjectPolicy)->update($manager, Project::factory()->managedBy($manager)->create())->allowed())->toBeTrue();
    });

    // Expected: denied with status 404.
    it('answers "not found" when another administrator tries to edit it', function () {
        $project = Project::factory()->managedBy(User::factory()->admin()->create())->create();
        $response = (new ProjectPolicy)->update(User::factory()->admin()->create(), $project);

        expect($response->denied())->toBeTrue()->and($response->status())->toBe(404);
    });
});

describe('ProjectPolicy::delete', function () {
    // Expected: true for a super admin.
    it('lets only a super administrator delete a project', function () {
        expect((new ProjectPolicy)->delete(User::factory()->superAdmin()->make(), Project::factory()->create()))->toBeTrue();
    });

    // Expected: false for the project's own manager.
    it('stops even the responsible administrator deleting it', function () {
        $manager = User::factory()->admin()->create();

        expect((new ProjectPolicy)->delete($manager, Project::factory()->managedBy($manager)->create()))->toBeFalse();
    });
});

describe('ProjectPolicy::manages (private, via view)', function () {
    // Expected: an admin is denied a project that has no manager.
    it('treats a project without a manager as off-limits to every administrator', function () {
        $project = Project::factory()->managedBy(null)->create();

        expect((new ProjectPolicy)->view(User::factory()->admin()->create(), $project)->allowed())->toBeFalse();
    });

    // Expected: the super admin is allowed.
    it('still lets the super administrator manage a project without a manager', function () {
        $project = Project::factory()->managedBy(null)->create();

        expect((new ProjectPolicy)->view(User::factory()->superAdmin()->create(), $project)->allowed())->toBeTrue();
    });
});
