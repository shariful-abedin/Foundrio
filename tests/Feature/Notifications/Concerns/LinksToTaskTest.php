<?php

/*
 * Tests for App\Notifications\Concerns\LinksToTask: the task link put in every
 * task notification. taskUrl() is protected, so it is tested through
 * TaskAssigned::toArray(), which uses it.
 *
 * Run: php artisan test tests/Feature/Notifications/Concerns/LinksToTaskTest.php
 */

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('LinksToTask::taskUrl (protected, via toArray)', function () {
    // Expected: an employee's link points to the task page in the employee panel.
    it('links an employee to the task page in the employee panel', function () {
        $task = Task::factory()->create();
        $employee = User::factory()->employee()->make();

        expect((new TaskAssigned($task, $task->creator))->toArray($employee)['url'])->toBe(route('employee.tasks.show', $task));
    });

    // Expected: a super admin's or admin's link points to the task page in the admin panel.
    it('links both administrator roles to the task page in the admin panel', function (string $role) {
        $task = Task::factory()->create();

        expect((new TaskAssigned($task, $task->creator))->toArray(User::factory()->{$role}()->make())['url'])
            ->toBe(route('admin.tasks.show', $task));
    })->with(['superAdmin', 'admin']);
});
