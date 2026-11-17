<?php

/*
 * Tests for App\Http\Controllers\Admin\ProjectController::destroy: deleting a
 * project (a soft delete; only the super administrator may do it).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerDestroyTest.php
 */

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ProjectController::destroy', function () {
    // Expected: the deletion is audited as "Deleted project P-… “Banani Tower”" and the page says "Project “Banani Tower” was deleted."
    it('audits the deletion and confirms it', function () {
        $project = Project::factory()->create(['name' => 'Banani Tower']);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->delete(route('admin.projects.destroy', $project), ['confirm_deletion' => '1'])
            ->assertSessionHas('status', 'Project “Banani Tower” was deleted.');

        expect(ActivityLog::where('event', AuditEvent::ProjectDeleted)->sole()->description)->toBe("Deleted project {$project->reference()} “Banani Tower”");
    });

    // Expected: the administrator responsible for the project gets 403, and an unticked confirmation keeps the project.
    it('refuses the responsible administrator and needs the box to be ticked', function () {
        $manager = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($manager)->create();

        $this->actingAs($manager)->delete(route('admin.projects.destroy', $project), ['confirm_deletion' => '1'])->assertForbidden();
        $this->actingAs(User::factory()->superAdmin()->create())->delete(route('admin.projects.destroy', $project))
            ->assertSessionHasErrors(['confirm_deletion' => 'Tick the box to confirm that you want to delete this project.']);

        expect($project->fresh()->trashed())->toBeFalse();
    });
});
