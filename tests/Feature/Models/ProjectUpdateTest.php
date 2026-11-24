<?php

/*
 * Tests for App\Models\ProjectUpdate: the project a progress note belongs to and who
 * wrote it (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/ProjectUpdateTest.php
 */

use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ProjectUpdate::project', function () {
    // Expected: the project the note was posted on, not another project.
    it('returns the project the note was posted on', function () {
        $project = Project::factory()->create();
        Project::factory()->create();
        $note = ProjectUpdate::factory()->for($project)->create();

        expect($note->project->is($project))->toBeTrue();
    });

    // Expected: null once the project has been deleted, because this relationship does
    // not include deleted projects.
    it('does not return a deleted project', function () {
        $project = Project::factory()->create();
        $note = ProjectUpdate::factory()->for($project)->create();
        $project->delete();

        expect($note->fresh()->project)->toBeNull();
    });
});

describe('ProjectUpdate::author', function () {
    // Expected: the administrator in user_id.
    it('returns the administrator who wrote the note', function () {
        $author = User::factory()->admin()->create();
        $note = ProjectUpdate::factory()->create(['user_id' => $author->id]);

        expect($note->author->is($author))->toBeTrue();
    });

    // Expected: the author is still returned after their account is deleted, so old
    // notes keep their name.
    it('still finds an author whose account was deleted', function () {
        $author = User::factory()->admin()->create(['name' => 'Arif Hossain']);
        $note = ProjectUpdate::factory()->create(['user_id' => $author->id]);
        $author->delete();

        expect($note->fresh()->author?->name)->toBe('Arif Hossain');
    });
});
