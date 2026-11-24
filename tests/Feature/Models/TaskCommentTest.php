<?php

/*
 * Tests for App\Models\TaskComment: which task a comment was posted on and who wrote
 * it (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/TaskCommentTest.php
 */

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('TaskComment::task', function () {
    // Expected: the comment's task is the task stored in task_id.
    it('is the task the comment was posted on', function () {
        $task = Task::factory()->create();

        expect(TaskComment::factory()->for($task)->create()->fresh()->task->id)->toBe($task->id);
    });

    // Expected: when comments on two tasks are loaded together, each gets its own task.
    it('gives each comment its own task when loaded together', function () {
        [$first, $second] = Task::factory()->count(2)->create();
        $onFirst = TaskComment::factory()->for($first)->create();
        $onSecond = TaskComment::factory()->for($second)->create();

        $comments = TaskComment::query()->with('task')->get()->keyBy('id');

        expect($comments[$onFirst->id]->task->id)->toBe($first->id)
            ->and($comments[$onSecond->id]->task->id)->toBe($second->id);
    });
});

describe('TaskComment::author', function () {
    // Expected: the author is the user stored in user_id.
    it('is the person who wrote the comment', function () {
        $employee = User::factory()->employee()->create();

        $comment = TaskComment::factory()->create(['user_id' => $employee->id]);

        expect($comment->fresh()->author->id)->toBe($employee->id);
    });

    // Expected: the author is still returned after their account is soft-deleted, so old
    // comments keep their name.
    it('still names the author after their account has been deleted', function () {
        $employee = User::factory()->employee()->create();
        $comment = TaskComment::factory()->create(['user_id' => $employee->id]);

        $employee->delete();

        expect($comment->fresh()->author)->not->toBeNull()
            ->and($comment->fresh()->author->name)->toBe($employee->name);
    });
});
