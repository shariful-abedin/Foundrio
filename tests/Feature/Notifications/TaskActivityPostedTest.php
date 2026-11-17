<?php

/*
 * Tests for App\Notifications\TaskActivityPosted: the notification sent when
 * someone comments on a task or posts a work update.
 *
 * Run: php artisan test tests/Feature/Notifications/TaskActivityPostedTest.php
 */

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskActivityPosted;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('TaskActivityPosted::via', function () {
    // Expected: the only delivery channel is ['database'].
    it('delivers only to the in-app notification list', function () {
        $task = Task::factory()->create();

        expect((new TaskActivityPosted($task, $task->creator, TaskActivityPosted::COMMENT))->via(User::factory()->employee()->make()))
            ->toBe(['database']);
    });

    // Expected: after sending, the employee has one stored notification titled "New work update".
    it('stores the notification when sent', function () {
        $task = Task::factory()->create();
        $employee = User::factory()->employee()->create();

        $employee->notify(new TaskActivityPosted($task, $task->creator, TaskActivityPosted::WORK_UPDATE));

        expect($employee->notifications()->sole()->data['title'])->toBe('New work update');
    });
});

describe('TaskActivityPosted::toArray', function () {
    // Expected: the title "New comment" and the message "Rajin Ahmed commented on “Survey the north wing”."
    it('announces a comment by its author', function () {
        $author = User::factory()->admin()->create(['name' => 'Rajin Ahmed']);
        $task = Task::factory()->create(['title' => 'Survey the north wing']);

        $data = (new TaskActivityPosted($task, $author, TaskActivityPosted::COMMENT))->toArray(User::factory()->employee()->make());

        expect($data['title'])->toBe('New comment')
            ->and($data['message'])->toBe('Rajin Ahmed commented on “Survey the north wing”.');
    });

    // Expected: the title "New work update" and the message "Arif Hossain posted a work update on “Survey the north wing”."
    it('announces a work update by its author', function () {
        $author = User::factory()->employee()->create(['name' => 'Arif Hossain']);
        $task = Task::factory()->create(['title' => 'Survey the north wing']);

        $data = (new TaskActivityPosted($task, $author, TaskActivityPosted::WORK_UPDATE))->toArray(User::factory()->admin()->make());

        expect($data['title'])->toBe('New work update')
            ->and($data['message'])->toBe('Arif Hossain posted a work update on “Survey the north wing”.');
    });
});
