<?php

/*
 * Tests for App\Services\TaskFileStorage: storing task files privately under generated
 * names, removing them again, and cleaning the display name (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Services/TaskFileStorageTest.php
 */

use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Services\TaskFileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->employee = User::factory()->employee()->create();
    $this->task = Task::factory()->assignedTo($this->employee)->create();
});

describe('TaskFileStorage::store', function () {
    // Expected: the file is saved on the private "local" disk in task-attachments/{task id}/
    // under a generated name, and the record keeps the original name "Site plan.pdf", the
    // type "application/pdf", the size 122880 bytes, the uploader and the task, with no
    // work update (a briefing file).
    it('stores a briefing file privately and records its details', function () {
        $file = UploadedFile::fake()->create('Site plan.pdf', 120, 'application/pdf');

        $attachment = app(TaskFileStorage::class)->store($this->task, $file, $this->employee);

        expect($attachment->exists)->toBeTrue()
            ->and($attachment->disk)->toBe('local')
            ->and($attachment->path)->toStartWith("task-attachments/{$this->task->id}/")->not->toContain('Site plan')
            ->and($attachment->original_name)->toBe('Site plan.pdf')
            ->and($attachment->mime_type)->toBe('application/pdf')
            ->and($attachment->size)->toBe(122880)
            ->and($attachment->uploaded_by)->toBe($this->employee->id)
            ->and($attachment->task_id)->toBe($this->task->id)
            ->and($attachment->task_submission_id)->toBeNull()
            ->and($attachment->isProofOfWork())->toBeFalse();
        Storage::disk('local')->assertExists($attachment->path);
    });

    // Expected: a file stored with a work update is linked to that update, so it counts as
    // proof of work.
    it('links a file stored with a work update to that update', function () {
        $submission = TaskSubmission::factory()->create(['task_id' => $this->task->id, 'user_id' => $this->employee->id]);

        $attachment = app(TaskFileStorage::class)->store($this->task, UploadedFile::fake()->image('photo.jpg'), $this->employee, $submission);

        expect($attachment->fresh()->task_submission_id)->toBe($submission->id)
            ->and($attachment->isProofOfWork())->toBeTrue();
    });
});

describe('TaskFileStorage::delete', function () {
    // Expected: the two given files are removed from the disk; a third file that was not
    // given stays.
    it('removes exactly the given files from the disk', function () {
        $storage = app(TaskFileStorage::class);
        $first = $storage->store($this->task, UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'), $this->employee);
        $second = $storage->store($this->task, UploadedFile::fake()->create('b.pdf', 1, 'application/pdf'), $this->employee);
        $kept = $storage->store($this->task, UploadedFile::fake()->create('c.pdf', 1, 'application/pdf'), $this->employee);

        $storage->delete([$first, $second]);

        Storage::disk('local')->assertMissing($first->path);
        Storage::disk('local')->assertMissing($second->path);
        Storage::disk('local')->assertExists($kept->path);
    });

    // Expected: deleting a file that is already gone, or an empty list, raises no error,
    // and the attachment records themselves are left in the database.
    it('tolerates missing files and leaves the records alone', function () {
        $storage = app(TaskFileStorage::class);
        $attachment = $storage->store($this->task, UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'), $this->employee);
        Storage::disk('local')->delete($attachment->path);

        $storage->delete([$attachment]);
        $storage->delete([]);

        expect(TaskAttachment::query()->whereKey($attachment->id)->exists())->toBeTrue();
    });
});

describe('TaskFileStorage::displayName (private, via store)', function () {
    // Expected: folder parts of the uploaded name are dropped: "C:\Users\Arif\plan.pdf" →
    // "plan.pdf" and "../../secret/report.pdf" → "report.pdf".
    it('keeps only the file name, without any folders', function () {
        $storage = app(TaskFileStorage::class);

        $windows = $storage->store($this->task, UploadedFile::fake()->create('C:\\Users\\Arif\\plan.pdf', 1, 'application/pdf'), $this->employee);
        $relative = $storage->store($this->task, UploadedFile::fake()->create('../../secret/report.pdf', 1, 'application/pdf'), $this->employee);

        expect($windows->original_name)->toBe('plan.pdf')
            ->and($relative->original_name)->toBe('report.pdf');
    });

    // Expected: control characters are removed ("site" + NUL + BEL + "plan.pdf" →
    // "siteplan.pdf"), a 250-character name is cut to 200 characters, and a name with
    // nothing left falls back to "file.pdf".
    it('removes control characters, shortens long names and falls back to a generic name', function () {
        $storage = app(TaskFileStorage::class);

        $controls = $storage->store($this->task, UploadedFile::fake()->create("site\x00\x07plan.pdf", 1, 'application/pdf'), $this->employee);
        $long = $storage->store($this->task, UploadedFile::fake()->create(str_repeat('a', 246).'.pdf', 1, 'application/pdf'), $this->employee);
        $empty = $storage->store($this->task, UploadedFile::fake()->create("\x01\x02", 1, 'application/pdf'), $this->employee);

        expect($controls->original_name)->toBe('siteplan.pdf')
            ->and(mb_strlen($long->original_name))->toBe(200)
            ->and($long->original_name)->toBe(str_repeat('a', 200))
            ->and($empty->original_name)->toBe('file.pdf');
    });
});
