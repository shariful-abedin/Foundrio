<?php

/*
 * Tests for App\Http\Controllers\Admin\ProjectUpdateController: posting a
 * progress note on a project.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/ProjectUpdateControllerTest.php
 */

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ProjectUpdateController::__invoke', function () {
    // Expected: the note is saved with its author, and the audit entry points to the new note's id.
    it('saves the note with its author and links it in the audit log', function () {
        $manager = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($manager)->create();

        $this->actingAs($manager)->post(route('admin.projects.updates.store', $project), ['body' => 'Piling finished on schedule.'])
            ->assertSessionHas('status', 'Update posted.');

        $update = ProjectUpdate::sole();
        expect($update->body)->toBe('Piling finished on schedule.')
            ->and($update->user_id)->toBe($manager->id)
            ->and($update->project_id)->toBe($project->id)
            ->and(ActivityLog::where('event', AuditEvent::ProjectUpdatePosted)->sole()->properties)->toBe(['update_id' => $update->id]);
    });

    // Expected: another administrator gets 404 and no note is saved.
    it('reports another administrator\'s project as not found and saves nothing', function () {
        $project = Project::factory()->managedBy(User::factory()->admin()->create())->create();

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.projects.updates.store', $project), ['body' => 'Hello'])
            ->assertNotFound();

        expect(ProjectUpdate::count())->toBe(0);
    });
});
