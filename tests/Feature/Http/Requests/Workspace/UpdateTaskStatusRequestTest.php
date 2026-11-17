<?php

/*
 * Tests for App\Http\Requests\Workspace\UpdateTaskStatusRequest: moving a task to
 * another status (for example from In Progress to Completed).
 *
 * Run: php artisan test tests/Feature/Http/Requests/Workspace/UpdateTaskStatusRequestTest.php
 */

use App\Enums\TaskStatus;
use App\Http\Requests\Workspace\UpdateTaskStatusRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('UpdateTaskStatusRequest::authorize', function () {
    // Expected: the assigned employee may change the status of an open task.
    it('lets the assignee change the status of an open task', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(UpdateTaskStatusRequest::class, ['status' => 'completed'], $employee, ['task' => Task::factory()->status(TaskStatus::InProgress)->assignedTo($employee)->create()], 'PATCH');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: the assignee is refused (403) once the task has been approved.
    it('refuses the assignee once the task is approved', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(UpdateTaskStatusRequest::class, ['status' => 'in_progress'], $employee, ['task' => Task::factory()->status(TaskStatus::Approved)->assignedTo($employee)->create()], 'PATCH');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('UpdateTaskStatusRequest::rules', function () {
    // Expected: a known status the employee may choose passes.
    it('accepts a known status', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(UpdateTaskStatusRequest::class, ['status' => 'completed'], $employee, ['task' => Task::factory()->status(TaskStatus::InProgress)->assignedTo($employee)->create()], 'PATCH');

        expect($result->passed())->toBeTrue();
    });

    // Expected: a status that does not exist ("paused") fails on "status".
    it('refuses a status that does not exist', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(UpdateTaskStatusRequest::class, ['status' => 'paused'], $employee, ['task' => Task::factory()->assignedTo($employee)->create()], 'PATCH');

        expect($result->errors)->toHaveKey('status');
    });
});

describe('UpdateTaskStatusRequest::after', function () {
    // Expected: an employee choosing Approved gets "You cannot move this task to Approved."
    it('refuses a move the user\'s role does not allow', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(UpdateTaskStatusRequest::class, ['status' => 'approved'], $employee, ['task' => Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create()], 'PATCH');

        expect($result->error('status'))->toBe('You cannot move this task to Approved.');
    });

    // Expected: choosing the status the task already has gets "The task is already In Progress."
    it('says so when the task already has that status', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(UpdateTaskStatusRequest::class, ['status' => 'in_progress'], $employee, ['task' => Task::factory()->status(TaskStatus::InProgress)->assignedTo($employee)->create()], 'PATCH');

        expect($result->error('status'))->toBe('The task is already In Progress.');
    });
});

describe('UpdateTaskStatusRequest::messages', function () {
    // Expected: "Choose a status." when none is sent.
    it('asks for a status when none is chosen', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(UpdateTaskStatusRequest::class, [], $employee, ['task' => Task::factory()->assignedTo($employee)->create()], 'PATCH');

        expect($result->error('status'))->toBe('Choose a status.');
    });

    // Expected: "Choose one of the listed statuses." for an unknown status.
    it('asks for one of the listed statuses', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(UpdateTaskStatusRequest::class, ['status' => 'paused'], $employee, ['task' => Task::factory()->assignedTo($employee)->create()], 'PATCH');

        expect($result->error('status'))->toBe('Choose one of the listed statuses.');
    });
});
