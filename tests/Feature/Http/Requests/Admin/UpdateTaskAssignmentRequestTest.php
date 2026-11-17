<?php

/*
 * Tests for App\Http\Requests\Admin\UpdateTaskAssignmentRequest: changing only
 * who a task is assigned to and when it is due (used by the JSON API).
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/UpdateTaskAssignmentRequestTest.php
 */

use App\Http\Requests\Admin\UpdateTaskAssignmentRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('UpdateTaskAssignmentRequest::rules', function () {
    // Expected: assignees and deadline alone are enough; title, description and priority are not asked for.
    it('validates only the assignees and the deadline', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id]);

        $result = $this->submitFormRequest(UpdateTaskAssignmentRequest::class, [
            'assignee_ids' => [$employee->id],
            'deadline' => now()->addDays(10)->toDateString(),
        ], $administrator, ['task' => $task], 'PUT');

        expect($result->passed())->toBeTrue();
    });

    // Expected: without assignees or a deadline the request fails on both fields.
    it('requires the assignees and the deadline', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->assignedTo(User::factory()->managedBy($administrator)->create())->create(['created_by' => $administrator->id]);

        $result = $this->submitFormRequest(UpdateTaskAssignmentRequest::class, [], $administrator, ['task' => $task], 'PUT');

        expect($result->errors)->toHaveKeys(['assignee_ids', 'deadline']);
    });
});

describe('UpdateTaskAssignmentRequest::deadlineRules (protected, via rules)', function () {
    // Expected: a new deadline before the task's stored start date is refused.
    it('refuses a deadline before the task\'s start date', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create([
            'created_by' => $administrator->id,
            'start_date' => now()->addDays(20)->toDateString(),
            'deadline' => now()->addDays(30),
        ]);

        $result = $this->submitFormRequest(UpdateTaskAssignmentRequest::class, [
            'assignee_ids' => [$employee->id],
            'deadline' => now()->addDays(10)->toDateString(),
        ], $administrator, ['task' => $task], 'PUT');

        expect($result->errors)->toHaveKey('deadline');
    });

    // Expected: an overdue task can be re-assigned while keeping its past deadline.
    it('accepts the task\'s unchanged past deadline', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->overdue()->assignedTo($employee)->create(['created_by' => $administrator->id]);

        $result = $this->submitFormRequest(UpdateTaskAssignmentRequest::class, [
            'assignee_ids' => [$employee->id],
            'deadline' => $task->deadline->toDateString(),
        ], $administrator, ['task' => $task], 'PUT');

        expect($result->passed())->toBeTrue();
    });
});
