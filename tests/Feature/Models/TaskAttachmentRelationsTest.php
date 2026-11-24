<?php

/*
 * Tests for App\Models\TaskAttachment: which task, work update and uploader a stored
 * task file belongs to (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/TaskAttachmentRelationsTest.php
 */

use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

describe('TaskAttachment::task', function () {
    // Expected: the file's task is the task stored in task_id.
    it('is the task the file was attached to', function () {
        $task = Task::factory()->create();

        expect(taskAttachmentRelationsFile($task)->fresh()->task->id)->toBe($task->id);
    });

    // Expected: when several files are loaded together, each one gets its own task.
    it('gives each file its own task when loaded together', function () {
        [$first, $second] = Task::factory()->count(2)->create();
        $firstFile = taskAttachmentRelationsFile($first);
        $secondFile = taskAttachmentRelationsFile($second);

        $files = TaskAttachment::query()->with('task')->get()->keyBy('id');

        expect($files[$firstFile->id]->task->id)->toBe($first->id)
            ->and($files[$secondFile->id]->task->id)->toBe($second->id);
    });
});

describe('TaskAttachment::submission', function () {
    // Expected: a proof-of-work file returns the work update it was uploaded with.
    it('is the work update a proof-of-work file was uploaded with', function () {
        $task = Task::factory()->create();
        $update = TaskSubmission::factory()->for($task)->create();

        expect(taskAttachmentRelationsFile($task, $update)->fresh()->submission->id)->toBe($update->id);
    });

    // Expected: a brief file (no work update) has no submission (null).
    it('is empty for a reference file attached to the brief', function () {
        expect(taskAttachmentRelationsFile(Task::factory()->create())->fresh()->submission)->toBeNull();
    });
});

describe('TaskAttachment::uploader', function () {
    // Expected: the uploader is the user stored in uploaded_by.
    it('is the person who uploaded the file', function () {
        $employee = User::factory()->employee()->create();

        $file = taskAttachmentRelationsFile(Task::factory()->create(), uploader: $employee);

        expect($file->fresh()->uploader->id)->toBe($employee->id);
    });

    // Expected: the uploader is still returned after their account is soft-deleted.
    it('still names the uploader after their account has been deleted', function () {
        $employee = User::factory()->employee()->create();
        $file = taskAttachmentRelationsFile(Task::factory()->create(), uploader: $employee);

        $employee->delete();

        expect($file->fresh()->uploader)->not->toBeNull()
            ->and($file->fresh()->uploader->trashed())->toBeTrue();
    });
});

/**
 * Stores a task file row; no real file is needed to test the relationships.
 */
function taskAttachmentRelationsFile(Task $task, ?TaskSubmission $update = null, ?User $uploader = null): TaskAttachment
{
    $attachment = (new TaskAttachment)->forceFill([
        'task_id' => $task->id,
        'task_submission_id' => $update?->id,
        'uploaded_by' => $uploader->id ?? $task->created_by,
        'disk' => 'local',
        'path' => 'tasks/'.Str::uuid().'.pdf',
        'original_name' => 'site-plan.pdf',
        'mime_type' => 'application/pdf',
        'size' => 2048,
    ]);
    $attachment->save();

    return $attachment;
}
