<?php

/*
 * Tests for App\Http\Requests\Admin\UpdateTaskRequest: editing an existing task.
 * Unlike a new task, an existing one may keep values that are no longer
 * selectable: its past deadline, its project and its current assignees.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/UpdateTaskRequestTest.php
 */

use App\Http\Requests\Admin\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

/**
 * An "edit task" form that keeps the task's current values unless overridden.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function editTaskForm(Task $task, array $overrides = []): array
{
    return [
        'title' => $task->title,
        'description' => $task->description,
        'assignee_ids' => $task->assignees()->pluck('users.id')->all(),
        'priority' => $task->priority->value,
        'deadline' => $task->deadline->toDateString(),
        'project_id' => $task->project_id,
        ...$overrides,
    ];
}

/**
 * An overdue task created by the administrator and assigned to one of their employees.
 */
function overdueTaskFor(User $administrator): Task
{
    $employee = User::factory()->managedBy($administrator)->create();

    return Task::factory()->overdue()->assignedTo($employee)->create(['created_by' => $administrator->id, 'start_date' => null]);
}

describe('UpdateTaskRequest::authorize', function () {
    // Expected: the administrator who manages the task may edit it.
    it('lets the administrator who manages the task edit it', function () {
        $administrator = User::factory()->admin()->create();
        $task = overdueTaskFor($administrator);

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task), $administrator, ['task' => $task], 'PUT');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: another administrator gets 404.
    it('answers "not found" to another administrator', function () {
        $task = overdueTaskFor(User::factory()->admin()->create());

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task), User::factory()->admin()->create(), ['task' => $task], 'PUT');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(404);
    });
});

describe('UpdateTaskRequest::deadlineRules (protected, via rules)', function () {
    // Expected: an overdue task can be saved with its past deadline unchanged (e.g. to fix a typo in the title).
    it('accepts an unchanged deadline even though it has passed', function () {
        $administrator = User::factory()->admin()->create();
        $task = overdueTaskFor($administrator);

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task, ['title' => 'Corrected title']), $administrator, ['task' => $task], 'PUT');

        expect($result->passed())->toBeTrue();
    });

    // Expected: a deadline before the submitted start date is refused, even if the deadline itself did not change.
    it('still refuses a deadline before the start date', function () {
        $administrator = User::factory()->admin()->create();
        $task = overdueTaskFor($administrator);

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task, ['start_date' => now()->toDateString()]), $administrator, ['task' => $task], 'PUT');

        expect($result->errors)->toHaveKey('deadline');
    });
});

describe('UpdateTaskRequest::deadlineChanged (protected, via rules)', function () {
    // Expected: moving the deadline to another past day counts as a change and is refused.
    it('treats a new past date as a change and refuses it', function () {
        $administrator = User::factory()->admin()->create();
        $task = overdueTaskFor($administrator);

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task, ['deadline' => now()->subDays(3)->toDateString()]), $administrator, ['task' => $task], 'PUT');

        expect($result->error('deadline'))->toBe('The deadline cannot be in the past or before the start date.');
    });

    // Expected: moving the deadline to a future day is a change that passes.
    it('accepts a change to a future date', function () {
        $administrator = User::factory()->admin()->create();
        $task = overdueTaskFor($administrator);

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task, ['deadline' => now()->addDays(3)->toDateString()]), $administrator, ['task' => $task], 'PUT');

        expect($result->passed())->toBeTrue();
    });
});

describe('UpdateTaskRequest::visibleProjectIds (protected, via rules)', function () {
    // Expected: the task may keep its project even after that project was handed to another administrator.
    it('lets the task keep its current project', function () {
        $administrator = User::factory()->admin()->create();
        $task = overdueTaskFor($administrator);
        $task->forceFill(['project_id' => Project::factory()->managedBy(User::factory()->admin()->create())->create()->id])->save();

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task->fresh()), $administrator, ['task' => $task->fresh()], 'PUT');

        expect($result->passed())->toBeTrue();
    });

    // Expected: moving the task to a different project the administrator cannot see is refused.
    it('refuses to move the task to another administrator\'s project', function () {
        $administrator = User::factory()->admin()->create();
        $task = overdueTaskFor($administrator);
        $othersProject = Project::factory()->managedBy(User::factory()->admin()->create())->create();

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task, ['project_id' => $othersProject->id]), $administrator, ['task' => $task], 'PUT');

        expect($result->error('project_id'))->toBe('Choose one of your projects.');
    });
});

describe('UpdateTaskRequest::assignableEmployeeIds (protected, via rules)', function () {
    // Expected: an assignee who has since been deactivated may stay on the task.
    it('lets a current assignee stay on the task after being deactivated', function () {
        $administrator = User::factory()->admin()->create();
        $task = overdueTaskFor($administrator);
        $task->assignees()->first()->forceFill(['is_active' => false])->save();

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task), $administrator, ['task' => $task], 'PUT');

        expect($result->passed())->toBeTrue();
    });

    // Expected: a deactivated employee who is not on the task yet cannot be added.
    it('refuses to add a new deactivated employee', function () {
        $administrator = User::factory()->admin()->create();
        $task = overdueTaskFor($administrator);
        $deactivated = User::factory()->managedBy($administrator)->inactive()->create();

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($task, ['assignee_ids' => [$deactivated->id]]), $administrator, ['task' => $task], 'PUT');

        expect($result->error('assignee_ids.0'))->toBe('Choose only your own active employees.');
    });
});

describe('UpdateTaskRequest::task (protected, via rules)', function () {
    // Expected: the deadline is compared with the task in the address, so its own past deadline is accepted.
    it('compares the deadline with the task being edited', function () {
        $administrator = User::factory()->admin()->create();
        $edited = overdueTaskFor($administrator);

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($edited), $administrator, ['task' => $edited], 'PUT');

        expect($result->passed())->toBeTrue();
    });

    // Expected: the same past deadline is refused for a different task whose deadline is in the future.
    it('treats another task\'s past deadline as a change for this task', function () {
        $administrator = User::factory()->admin()->create();
        $overdue = overdueTaskFor($administrator);
        $upcoming = Task::factory()->assignedTo($overdue->assignees()->first())->create(['created_by' => $administrator->id]);

        $result = $this->submitFormRequest(UpdateTaskRequest::class, editTaskForm($upcoming, ['deadline' => $overdue->deadline->toDateString()]), $administrator, ['task' => $upcoming], 'PUT');

        expect($result->errors)->toHaveKey('deadline');
    });
});
