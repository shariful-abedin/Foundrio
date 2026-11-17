<?php

/*
 * Tests for App\Notifications\TaskStatusChanged: the notification sent when a
 * task moves to another status.
 *
 * Run: php artisan test tests/Feature/Notifications/TaskStatusChangedTest.php
 */

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('TaskStatusChanged::via', function () {
    // Expected: the only delivery channel is ['database'].
    it('delivers only to the in-app notification list', function () {
        $task = Task::factory()->create();

        expect((new TaskStatusChanged($task, $task->creator, TaskStatus::Pending))->via(User::factory()->admin()->make()))->toBe(['database']);
    });

    // Expected: after sending, the administrator has one stored notification titled "Task marked Completed".
    it('stores the notification for the administrator when sent', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->status(TaskStatus::Completed)->create(['created_by' => $administrator->id]);

        $administrator->notify(new TaskStatusChanged($task, User::factory()->employee()->create(), TaskStatus::InProgress));

        expect($administrator->notifications()->sole()->data['title'])->toBe('Task marked Completed');
    });
});

describe('TaskStatusChanged::toArray', function () {
    // Expected: the message "Arif Hossain moved “Pour the slab” from In Progress to Completed."
    it('describes the move from the previous status to the current one', function () {
        $employee = User::factory()->employee()->create(['name' => 'Arif Hossain']);
        $task = Task::factory()->status(TaskStatus::Completed)->create(['title' => 'Pour the slab']);

        $data = (new TaskStatusChanged($task, $employee, TaskStatus::InProgress))->toArray(User::factory()->admin()->make());

        expect($data['title'])->toBe('Task marked Completed')
            ->and($data['message'])->toBe('Arif Hossain moved “Pour the slab” from In Progress to Completed.');
    });

    // Expected: the title "Task marked Revision Required" and a link to the employee's own task page.
    it('tells the assignee about a revision request with a link to their own task page', function () {
        $task = Task::factory()->status(TaskStatus::RevisionRequired)->create(['title' => 'Pour the slab']);
        $employee = User::factory()->employee()->make();

        $data = (new TaskStatusChanged($task, $task->creator, TaskStatus::Completed))->toArray($employee);

        expect($data['title'])->toBe('Task marked Revision Required')
            ->and($data['url'])->toBe(route('employee.tasks.show', $task));
    });
});
