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
