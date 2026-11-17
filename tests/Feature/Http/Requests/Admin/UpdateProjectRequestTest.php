<?php

/*
 * Tests for App\Http\Requests\Admin\UpdateProjectRequest: editing a project and
 * its team.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/UpdateProjectRequestTest.php
 */

use App\Http\Requests\Admin\UpdateProjectRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

/**
 * A valid "edit project" form.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function editProjectForm(array $overrides = []): array
{
    return [
        'name' => 'Gulshan Lakeview Residence',
        'category' => 'residential',
        'status' => 'under_construction',
        'location' => 'Gulshan 2, Dhaka',
        'summary' => 'A twelve-storey residential tower facing the lake.',
        'description' => 'Full architectural and structural design.',
        ...$overrides,
    ];
}

describe('UpdateProjectRequest::authorize', function () {
    // Expected: the administrator responsible for the project may edit it.
    it('lets the responsible administrator edit the project', function () {
        $manager = User::factory()->admin()->create();

        $result = $this->submitFormRequest(UpdateProjectRequest::class, editProjectForm(), $manager, ['project' => Project::factory()->managedBy($manager)->create()], 'PUT');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: another administrator gets 404.
    it('answers "not found" to another administrator', function () {
        $project = Project::factory()->managedBy(User::factory()->admin()->create())->create();

        $result = $this->submitFormRequest(UpdateProjectRequest::class, editProjectForm(), User::factory()->admin()->create(), ['project' => $project], 'PUT');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(404);
    });
});

describe('UpdateProjectRequest::assignableEmployeeIds (protected, via rules)', function () {
    // Expected: a team member who has since been deactivated may stay on the team when the project is saved.
    it('keeps current team members, even ones who are no longer selectable', function () {
        $manager = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($manager)->create();
        $departed = User::factory()->managedBy($manager)->inactive()->create();
        $project->members()->attach($departed->id, ['assigned_by' => $manager->id]);

        $result = $this->submitFormRequest(UpdateProjectRequest::class, editProjectForm(['member_ids' => [$departed->id]]), $manager, ['project' => $project], 'PUT');

        expect($result->passed())->toBeTrue();
    });

    // Expected: a deactivated employee who is not on the team yet cannot be added.
    it('still refuses to add a new deactivated employee', function () {
        $manager = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($manager)->create();
        $deactivated = User::factory()->managedBy($manager)->inactive()->create();

        $result = $this->submitFormRequest(UpdateProjectRequest::class, editProjectForm(['member_ids' => [$deactivated->id]]), $manager, ['project' => $project], 'PUT');

        expect($result->error('member_ids.0'))->toBe('Choose team members from your own active employees.');
    });
});
