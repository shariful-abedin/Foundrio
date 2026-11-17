<?php

/*
 * Tests for App\Models\Project: project reference, progress percentage and who manages
 * it.
 *
 * Run: php artisan test tests/Feature/Models/ProjectTest.php
 */

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function projectWithProgress(Project $project): Project
{
    return Project::query()->whereKey($project->id)->withTaskProgress()->sole();
}

describe('Project::reference', function () {
    // Expected: id 7 → "P-0007", 42 → "P-0042", 1234 → "P-1234".
    it('pads the id to four digits after the P- prefix', function (int $id, string $reference) {
        expect((new Project)->forceFill(['id' => $id])->reference())->toBe($reference);
    })->with([[7, 'P-0007'], [42, 'P-0042'], [1234, 'P-1234']]);

    // Expected: id 123456 → "P-123456".
    it('keeps every digit of an id longer than four digits', function () {
        expect((new Project)->forceFill(['id' => 123456])->reference())->toBe('P-123456');
    });
});

describe('Project::progress', function () {
    // Expected: 2 of 3 tasks done → 66 (rounded down, not 67).
    it('is the share of the project\'s tasks that are done, rounded down', function () {
        $project = Project::factory()->status(ProjectStatus::UnderConstruction)->create();
        Task::factory()->status(TaskStatus::Completed)->create(['project_id' => $project->id]);
        Task::factory()->status(TaskStatus::Approved)->create(['project_id' => $project->id]);
        Task::factory()->create(['project_id' => $project->id]);

        expect(projectWithProgress($project)->progress())->toBe(66);
    });

    // Expected: returns 0.
    it('is 0 for a project without tasks', function () {
        $project = Project::factory()->status(ProjectStatus::InDesign)->create();

        expect(projectWithProgress($project)->progress())->toBe(0);
    });

    // Expected: returns 100.
    it('is always 100 for a completed project, even with open tasks', function () {
        $project = Project::factory()->status(ProjectStatus::Completed)->create();
        Task::factory()->create(['project_id' => $project->id]);

        expect(projectWithProgress($project)->progress())->toBe(100);
    });
});

describe('Project::isManagedBy', function () {
    // Expected: returns true.
    it('is true for the administrator responsible for the project', function () {
        $manager = User::factory()->admin()->create();

        expect(Project::factory()->managedBy($manager)->create()->isManagedBy($manager))->toBeTrue();
    });

    // Expected: false in both cases.
    it('is false for another administrator, and for a project with no manager', function () {
        $manager = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();

        expect(Project::factory()->managedBy($manager)->create()->isManagedBy($other))->toBeFalse()
            ->and(Project::factory()->managedBy(null)->create()->isManagedBy($manager))->toBeFalse();
    });
});
