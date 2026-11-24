<?php

/*
 * Tests for App\Http\Controllers\Workspace\TaskAttachmentController: downloading a
 * private task file safely (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Workspace/TaskAttachmentControllerTest.php
 */

use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->employee = User::factory()->employee()->create();
    $this->task = Task::factory()->assignedTo($this->employee)->create();

    // A file record as TaskFileStorage would save it, written to the fake private disk.
    $this->attachment = (new TaskAttachment([
        'disk' => 'local',
        'path' => "task-attachments/{$this->task->id}/generated-name.html",
        'original_name' => 'site-photo.html',
        'mime_type' => 'text/html',
        'size' => 42,
    ]))->forceFill(['task_id' => $this->task->id, 'uploaded_by' => $this->employee->id]);
    $this->attachment->save();
});

describe('TaskAttachmentController::__invoke', function () {
    // Expected: even an HTML file is sent as a download ("attachment", original name
    // "site-photo.html") with Content-Type "application/octet-stream" and
    // "X-Content-Type-Options: nosniff", so the browser never renders it.
    it('always sends the file as a plain download, never as a page', function () {
        Storage::disk('local')->put($this->attachment->path, '<script>alert(1)</script>');

        $response = $this->actingAs($this->employee)->get(route('workspace.files.show', $this->attachment));

        $response->assertOk();
        $response->assertDownload('site-photo.html');
        $response->assertHeader('Content-Type', 'application/octet-stream');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        expect($response->headers->get('Content-Disposition'))->toStartWith('attachment;');
    });

    // Expected: 404 Not Found when the record exists but the file is missing from the disk.
    it('answers not found when the stored file is missing', function () {
        $this->actingAs($this->employee)->get(route('workspace.files.show', $this->attachment))->assertNotFound();
    });

    // Expected: once the task is deleted, its files answer 404 Not Found, even for the
    // super administrator.
    it('answers not found for files of a deleted task', function () {
        Storage::disk('local')->put($this->attachment->path, 'content');
        $this->task->delete();

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('workspace.files.show', $this->attachment))->assertNotFound();
        $this->actingAs($this->employee)->get(route('workspace.files.show', $this->attachment))->assertNotFound();
    });
});
