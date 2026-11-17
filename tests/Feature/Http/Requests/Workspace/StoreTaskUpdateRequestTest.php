<?php

/*
 * Tests for App\Http\Requests\Workspace\StoreTaskUpdateRequest: posting a work
 * update with notes and/or files on a task.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Workspace/StoreTaskUpdateRequestTest.php
 */

use App\Http\Requests\Workspace\StoreTaskUpdateRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('StoreTaskUpdateRequest::authorize', function () {
    // Expected: the assigned employee may post a work update.
    it('lets the assigned employee post an update', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreTaskUpdateRequest::class, ['notes' => 'Floor 3 done.'], $employee, ['task' => Task::factory()->assignedTo($employee)->create()]);

        expect($result->authorized)->toBeTrue();
    });

    // Expected: a colleague who is not assigned gets 404.
    it('answers "not found" to a colleague who is not assigned', function () {
        $task = Task::factory()->assignedTo(User::factory()->employee()->create())->create();

        $result = $this->submitFormRequest(StoreTaskUpdateRequest::class, ['notes' => 'Hello'], User::factory()->employee()->create(), ['task' => $task]);

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(404);
    });
});

describe('StoreTaskUpdateRequest::rules', function () {
    // Expected: files alone (without notes) are enough.
    it('accepts files without notes', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreTaskUpdateRequest::class, [], $employee, ['task' => Task::factory()->assignedTo($employee)->create()], files: [
            'files' => [UploadedFile::fake()->create('drawing.pdf', 200, 'application/pdf')],
        ]);

        expect($result->passed())->toBeTrue();
    });

    // Expected: an .exe file and a file over 10 MB are both refused.
    it('refuses programs and files larger than 10 MB', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreTaskUpdateRequest::class, ['notes' => 'See files'], $employee, ['task' => Task::factory()->assignedTo($employee)->create()], files: [
            'files' => [
                UploadedFile::fake()->create('setup.exe', 100, 'application/x-msdownload'),
                UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf'),
            ],
        ]);

        expect($result->errors)->toHaveKeys(['files.0', 'files.1']);
    });
});

describe('StoreTaskUpdateRequest::messages', function () {
    // Expected: "Describe your progress or attach at least one file." when both are missing.
    it('asks for notes or a file when the update is empty', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreTaskUpdateRequest::class, [], $employee, ['task' => Task::factory()->assignedTo($employee)->create()]);

        expect($result->error('notes'))->toBe('Describe your progress or attach at least one file.');
    });

    // Expected: six files get "Attach at most 5 files at a time."
    it('explains the five-file limit', function () {
        $employee = User::factory()->employee()->create();
        $files = array_map(fn (int $number): UploadedFile => UploadedFile::fake()->create("page-{$number}.pdf", 10, 'application/pdf'), range(1, 6));

        $result = $this->submitFormRequest(StoreTaskUpdateRequest::class, [], $employee, ['task' => Task::factory()->assignedTo($employee)->create()], files: ['files' => $files]);

        expect($result->error('files'))->toBe('Attach at most 5 files at a time.');
    });
});

describe('StoreTaskUpdateRequest::uploads', function () {
    // Expected: the uploaded files as a simple list, in the order they were attached.
    it('returns the uploaded files as a list', function () {
        $employee = User::factory()->employee()->create();
        $drawing = UploadedFile::fake()->create('drawing.pdf', 50, 'application/pdf');
        $photo = UploadedFile::fake()->image('site.jpg');

        $result = $this->submitFormRequest(StoreTaskUpdateRequest::class, [], $employee, ['task' => Task::factory()->assignedTo($employee)->create()], files: ['files' => [$drawing, $photo]]);

        expect(array_map(fn (UploadedFile $file): string => $file->getClientOriginalName(), $result->request->uploads()))
            ->toBe(['drawing.pdf', 'site.jpg']);
    });

    // Expected: an empty list when only notes were sent.
    it('returns an empty list when no files were attached', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreTaskUpdateRequest::class, ['notes' => 'Floor 3 done.'], $employee, ['task' => Task::factory()->assignedTo($employee)->create()]);

        expect($result->request->uploads())->toBe([]);
    });
});
