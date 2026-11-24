<?php

/*
 * Tests for App\Models\ActivityLog: which staff member an audit entry belongs to and
 * which record it is about (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/ActivityLogTest.php
 */

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ActivityLog::user', function () {
    // Expected: the entry's user is the staff member stored in user_id, even after their
    // account is soft-deleted.
    it('is the staff member who did it, even after their account is deleted', function () {
        $administrator = User::factory()->admin()->create();
        $entry = ActivityLog::create(['user_id' => $administrator->id, 'event' => AuditEvent::Login, 'description' => 'Signed in']);

        $administrator->delete();

        expect($entry->fresh()->user->id)->toBe($administrator->id);
    });

    // Expected: an entry with no user (e.g. a failed sign-in for an unknown address) has no
    // user (null).
    it('is empty for an entry not made by a signed-in user', function () {
        $entry = ActivityLog::create(['event' => AuditEvent::LoginFailed, 'description' => 'Failed sign-in for unknown@example.com']);

        expect($entry->fresh()->user)->toBeNull();
    });
});

describe('ActivityLog::subject', function () {
    // Expected: an entry stored with subject type "task" resolves to that Task, and one
    // with type "project" resolves to that Project.
    it('resolves the record the entry is about from its short type name', function () {
        $task = Task::factory()->create();
        $project = Project::factory()->create();
        $aboutTask = ActivityLog::create(['event' => AuditEvent::TaskCreated, 'description' => 'Created a task', 'subject_type' => 'task', 'subject_id' => $task->id]);
        $aboutProject = ActivityLog::create(['event' => AuditEvent::TaskUpdated, 'description' => 'Changed a project', 'subject_type' => 'project', 'subject_id' => $project->id]);

        expect($aboutTask->fresh()->subject)->toBeInstanceOf(Task::class)
            ->and($aboutTask->fresh()->subject->id)->toBe($task->id)
            ->and($aboutProject->fresh()->subject)->toBeInstanceOf(Project::class)
            ->and($aboutProject->fresh()->subject->id)->toBe($project->id);
    });

    // Expected: an entry not about any record (sign-in) has no subject (null).
    it('is empty for an entry that is not about a record', function () {
        $entry = ActivityLog::create(['user_id' => User::factory()->admin()->create()->id, 'event' => AuditEvent::Logout, 'description' => 'Signed out']);

        expect($entry->fresh()->subject)->toBeNull();
    });

    // Expected: associating a task stores the short alias "task", not the PHP class name.
    it('stores the short type name, not the class name, when a record is associated', function () {
        $task = Task::factory()->create();
        $entry = new ActivityLog(['event' => AuditEvent::TaskAssigned, 'description' => 'Assigned a task']);

        $entry->subject()->associate($task)->save();

        expect($entry->fresh()->subject_type)->toBe('task')
            ->and($entry->fresh()->subject_id)->toBe($task->id);
    });
});
