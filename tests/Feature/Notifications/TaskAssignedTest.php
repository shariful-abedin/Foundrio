<?php

/*
 * Tests for App\Notifications\TaskAssigned: the notification an employee gets
 * when a task is assigned to them.
 *
 * Run: php artisan test tests/Feature/Notifications/TaskAssignedTest.php
 */

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('TaskAssigned::via', function () {
    // Expected: the only delivery channel is ['database'] (the in-app list), never e-mail.
    it('delivers only to the in-app notification list, never by e-mail', function () {
        $task = Task::factory()->create();

        expect((new TaskAssigned($task, $task->creator))->via(User::factory()->employee()->make()))->toBe(['database']);
    });

    // Expected: after sending, the employee has one stored notification titled "New task assigned".
    it('stores the notification for the assignee when sent', function () {
        $task = Task::factory()->create();
        $employee = User::factory()->employee()->create();

        $employee->notify(new TaskAssigned($task, $task->creator));

        expect($employee->notifications()->sole()->data['title'])->toBe('New task assigned');
    });
});

describe('TaskAssigned::toArray', function () {
    // Expected: the message "Rajin Ahmed assigned you “Survey the north wing”, due 5 Dec 2026."
    it('names who assigned the task, the task and its due date', function () {
        $assigner = User::factory()->admin()->create(['name' => 'Rajin Ahmed']);
        $task = Task::factory()->create(['title' => 'Survey the north wing', 'deadline' => '2026-12-05 17:00:00', 'created_by' => $assigner->id]);

        $data = (new TaskAssigned($task, $assigner))->toArray(User::factory()->employee()->make());

        expect($data['title'])->toBe('New task assigned')
            ->and($data['message'])->toBe('Rajin Ahmed assigned you “Survey the north wing”, due 5 Dec 2026.');
    });

    // Expected: the stored data has exactly the keys title, message and url.
    it('returns exactly a title, a message and a link', function () {
        $task = Task::factory()->create();

        expect(array_keys((new TaskAssigned($task, $task->creator))->toArray(User::factory()->employee()->make())))
            ->toBe(['title', 'message', 'url']);
    });
});
