<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->administrator = User::factory()->admin()->create();
    $this->employee = User::factory()->managedBy($this->administrator)->create();
    $this->task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id]);
});

test('who can see a task', function (Closure $viewer, bool $canSee) {
    $user = $viewer($this);

    expect($user->can('view', $this->task))->toBe($canSee)
        ->and(Task::query()->visibleTo($user)->whereKey($this->task->id)->exists())->toBe($canSee);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), true],
    'administrator who assigned it' => [fn ($test) => $test->administrator, true],
    'unrelated administrator' => [fn () => User::factory()->admin()->create(), false],
    'assigned employee' => [fn ($test) => $test->employee, true],
    'another employee of the same administrator' => [fn ($test) => User::factory()->managedBy($test->administrator)->create(), false],
    'website user' => [fn () => User::factory()->create(), false],
]);

test('an administrator also sees tasks in projects they manage and tasks of employees they manage', function () {
    $otherAdministrator = User::factory()->admin()->create();
    $project = Project::factory()->managedBy($otherAdministrator)->create();
    $taskInProject = Task::factory()->create(['project_id' => $project->id]);
    $taskOfManagedEmployee = Task::factory()->assignedTo(User::factory()->managedBy($otherAdministrator)->create())->create();

    expect($otherAdministrator->can('view', $taskInProject))->toBeTrue()
        ->and($otherAdministrator->can('view', $taskOfManagedEmployee))->toBeTrue()
        ->and($otherAdministrator->can('view', $this->task))->toBeFalse();
});

test('a task the user cannot see is reported as not found', function () {
    $response = (new TaskPolicy)->view(User::factory()->employee()->create(), $this->task);

    expect($response->denied())->toBeTrue()->and($response->status())->toBe(404);
});

test('who can create, edit and delete tasks', function (Closure $actor, bool $canCreate, bool $canEdit) {
    $user = $actor($this);

    expect($user->can('create', Task::class))->toBe($canCreate)
        ->and($user->can('update', $this->task))->toBe($canEdit)
        ->and($user->can('delete', $this->task))->toBe($canEdit);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), true, true],
    'responsible administrator' => [fn ($test) => $test->administrator, true, true],
    'unrelated administrator' => [fn () => User::factory()->admin()->create(), true, false],
    'assigned employee' => [fn ($test) => $test->employee, false, false],
]);

test('an employee cannot change an approved task, an administrator can', function () {
    $this->task->forceFill(['status' => TaskStatus::Approved])->save();

    expect($this->employee->can('changeStatus', $this->task))->toBeFalse()
        ->and($this->administrator->can('changeStatus', $this->task))->toBeTrue();
});

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Policies/TaskPolicyTest.php --filter="TaskPolicy::"
 */
describe('TaskPolicy::viewAny', function () {
    // Expected: true for super admin, admin and employee.
    it('lets every staff role open task lists', function (string $role) {
        expect((new TaskPolicy)->viewAny(User::factory()->{$role}()->make()))->toBeTrue();
    })->with(['superAdmin', 'admin', 'employee']);

    // Expected: returns false.
    it('refuses an account with the retired User role', function () {
        expect((new TaskPolicy)->viewAny(User::factory()->make()))->toBeFalse();
    });
});

describe('TaskPolicy::view', function () {
    // Expected: allowed for all three.
    it('lets the assignee, the managing administrator and the super administrator see a task', function () {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $admin->id]);

        expect((new TaskPolicy)->view($employee, $task)->allowed())->toBeTrue()
            ->and((new TaskPolicy)->view($admin, $task)->allowed())->toBeTrue()
            ->and((new TaskPolicy)->view(User::factory()->superAdmin()->create(), $task)->allowed())->toBeTrue();
    });

    // Expected: denied with status 404.
    it('answers "not found" to a colleague who is not assigned', function () {
        $task = Task::factory()->assignedTo(User::factory()->employee()->create())->create();
        $response = (new TaskPolicy)->view(User::factory()->employee()->create(), $task);

        expect($response->denied())->toBeTrue()->and($response->status())->toBe(404);
    });
});

describe('TaskPolicy::create', function () {
    // Expected: true for super admin and admin.
    it('lets administrators assign tasks', function (string $role) {
        expect((new TaskPolicy)->create(User::factory()->{$role}()->make()))->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: returns false.
    it('stops employees creating tasks', function () {
        expect((new TaskPolicy)->create(User::factory()->employee()->make()))->toBeFalse();
    });
});

describe('TaskPolicy::update', function () {
    // Expected: the policy allows it.
    it('lets the administrator who manages the task edit it', function () {
        $admin = User::factory()->admin()->create();

        expect((new TaskPolicy)->update($admin, Task::factory()->create(['created_by' => $admin->id]))->allowed())->toBeTrue();
    });

    // Expected: denied with status 404.
    it('answers "not found" to the assignee, who may see the task but not edit it', function () {
        $employee = User::factory()->employee()->create();
        $response = (new TaskPolicy)->update($employee, Task::factory()->assignedTo($employee)->create());

        expect($response->denied())->toBeTrue()->and($response->status())->toBe(404);
    });
});

describe('TaskPolicy::delete', function () {
    // Expected: the policy allows it.
    it('lets the super administrator delete any task', function () {
        expect((new TaskPolicy)->delete(User::factory()->superAdmin()->create(), Task::factory()->create())->allowed())->toBeTrue();
    });

    // Expected: denied with status 404.
    it('stops an administrator deleting a task they do not manage', function () {
        $response = (new TaskPolicy)->delete(User::factory()->admin()->create(), Task::factory()->create());

        expect($response->denied())->toBeTrue()->and($response->status())->toBe(404);
    });
});

describe('TaskPolicy::changeStatus', function () {
    // Expected: the policy allows it.
    it('lets the assignee move an open task forward', function () {
        $employee = User::factory()->employee()->create();

        expect((new TaskPolicy)->changeStatus($employee, Task::factory()->assignedTo($employee)->create())->allowed())->toBeTrue();
    });

    // Expected: denied with "This task has been approved and can no longer be changed."
    it('refuses the assignee once the task is approved, with an explanation', function () {
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->status(TaskStatus::Approved)->assignedTo($employee)->create();
        $response = (new TaskPolicy)->changeStatus($employee, $task);

        expect($response->denied())->toBeTrue()
            ->and($response->message())->toBe('This task has been approved and can no longer be changed.');
    });

    // Expected: denied with status 404.
    it('answers "not found" to someone who cannot see the task', function () {
        $response = (new TaskPolicy)->changeStatus(User::factory()->employee()->create(), Task::factory()->create());

        expect($response->denied())->toBeTrue()->and($response->status())->toBe(404);
    });
});

describe('TaskPolicy::canSee (private, via view)', function () {
    // Expected: the policy allows it.
    it('lets an administrator see a task in a project they manage, even if someone else created it', function () {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($admin)->create();

        expect((new TaskPolicy)->view($admin, Task::factory()->create(['project_id' => $project->id]))->allowed())->toBeTrue();
    });

    // Expected: denied for the retired User role.
    it('lets nobody without a staff role see a task, even one attached to them', function () {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        $task->assignees()->attach($user->id, ['assigned_by' => $task->created_by]);

        expect((new TaskPolicy)->view($user, $task)->allowed())->toBeFalse();
    });
});
