<?php

/*
 * Tests for App\Models\TaskSubmission: the task a work update belongs to, who posted it,
 * who reviewed it and the files uploaded with it (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/TaskSubmissionTest.php
 */

use App\Enums\SubmissionStatus;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

describe('TaskSubmission::task', function () {
    // Expected: the work update's task is the task stored in task_id.
    it('is the task the work update was posted on', function () {
        $task = Task::factory()->create();

        expect(TaskSubmission::factory()->for($task)->create()->fresh()->task->id)->toBe($task->id);
    });

    // Expected: when updates on two tasks are loaded together, each gets its own task.
    it('gives each work update its own task when loaded together', function () {
        [$first, $second] = Task::factory()->count(2)->create();
        $onFirst = TaskSubmission::factory()->for($first)->create();
        $onSecond = TaskSubmission::factory()->for($second)->create();

        $updates = TaskSubmission::query()->with('task')->get()->keyBy('id');

        expect($updates[$onFirst->id]->task->id)->toBe($first->id)
            ->and($updates[$onSecond->id]->task->id)->toBe($second->id);
    });
});

describe('TaskSubmission::submitter', function () {
    // Expected: the submitter is the employee stored in user_id.
    it('is the employee who posted the work update', function () {
        $employee = User::factory()->employee()->create();

        $update = TaskSubmission::factory()->create(['user_id' => $employee->id]);

        expect($update->fresh()->submitter->id)->toBe($employee->id);
    });

    // Expected: the submitter is still returned after their account is soft-deleted.
    it('still names the employee after their account has been deleted', function () {
        $employee = User::factory()->employee()->create();
        $update = TaskSubmission::factory()->create(['user_id' => $employee->id]);

        $employee->delete();

        expect($update->fresh()->submitter)->not->toBeNull()
            ->and($update->fresh()->submitter->trashed())->toBeTrue();
    });
});

describe('TaskSubmission::reviewer', function () {
    // Expected: the reviewer is the administrator stored in reviewed_by.
    it('is the administrator who reviewed the work update', function () {
        $administrator = User::factory()->admin()->create();

        $update = TaskSubmission::factory()->create([
            'status' => SubmissionStatus::Approved,
            'reviewed_by' => $administrator->id,
            'reviewed_at' => now(),
        ]);

        expect($update->fresh()->reviewer->id)->toBe($administrator->id);
    });

    // Expected: an update still awaiting review has no reviewer (null).
    it('is empty while the update is awaiting review', function () {
        $update = TaskSubmission::factory()->create();

        expect($update->fresh()->reviewer)->toBeNull()
            ->and($update->fresh()->status)->toBe(SubmissionStatus::Pending);
    });

    // Expected: the reviewer is still returned after their account is soft-deleted.
    it('still names the reviewer after their account has been deleted', function () {
        $administrator = User::factory()->admin()->create();
        $update = TaskSubmission::factory()->create(['reviewed_by' => $administrator->id, 'reviewed_at' => now()]);

        $administrator->delete();

        expect($update->fresh()->reviewer->id)->toBe($administrator->id);
    });
});

describe('TaskSubmission::attachments', function () {
    // Expected: only the two files uploaded with this update are listed, not the task's
    // brief file and not the file of another update on the same task.
    it('lists only the files uploaded with this work update', function () {
        $task = Task::factory()->create();
        $update = TaskSubmission::factory()->for($task)->create();
        $files = [taskSubmissionFile($task, $update), taskSubmissionFile($task, $update)];
        taskSubmissionFile($task);
        taskSubmissionFile($task, TaskSubmission::factory()->for($task)->create());

        expect($update->attachments()->pluck('id')->all())->toEqualCanonicalizing(collect($files)->pluck('id')->all());
    });

    // Expected: an update posted with notes only has no files.
    it('is empty for an update posted without files', function () {
        $task = Task::factory()->create();
        taskSubmissionFile($task);

        expect(TaskSubmission::factory()->for($task)->create()->attachments()->count())->toBe(0);
    });
});

/**
 * Stores a task file row; with a work update it is that update's proof of work.
 */
function taskSubmissionFile(Task $task, ?TaskSubmission $update = null): TaskAttachment
{
    $attachment = (new TaskAttachment)->forceFill([
        'task_id' => $task->id,
        'task_submission_id' => $update?->id,
        'uploaded_by' => $update->user_id ?? $task->created_by,
        'disk' => 'local',
        'path' => 'tasks/'.Str::uuid().'.jpg',
        'original_name' => 'site-photo.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 4096,
    ]);
    $attachment->save();

    return $attachment;
}
