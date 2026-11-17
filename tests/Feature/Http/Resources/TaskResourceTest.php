<?php

/*
 * Tests for App\Http\Resources\TaskResource: the JSON shape of a task in the API.
 *
 * Run: php artisan test tests/Feature/Http/Resources/TaskResourceTest.php
 */

use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

describe('TaskResource::toArray', function () {
    // Expected: project is null, assignees is an empty list, and reference, status and deadline are filled in.
    it('shows a task without a project or assignees with null and empty values', function () {
        $task = Task::factory()->create(['project_id' => null]);

        $data = (new TaskResource($task->fresh()))->toArray(new Request);

        expect($data['project'])->toBeNull()
            ->and($data['assignees'])->toBe([])
            ->and($data['reference'])->toBe($task->reference())
            ->and($data['status'])->toBe('pending')
            ->and($data['deadline'])->toBe($task->deadline->toIso8601String());
    });

    // Expected: project, assignees and creator appear as {id, name} only, and no e-mail address appears anywhere.
    it('reduces the project, assignees and creator to id and name, never their e-mail or role', function () {
        $creator = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $project = Project::factory()->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $creator->id, 'project_id' => $project->id]);

        $data = (new TaskResource($task->fresh()))->toArray(new Request);

        expect($data['project'])->toBe(['id' => $project->id, 'name' => $project->name])
            ->and($data['assignees'])->toBe([['id' => $employee->id, 'name' => $employee->name]])
            ->and($data['created_by'])->toBe(['id' => $creator->id, 'name' => $creator->name])
            ->and(json_encode($data))->not->toContain($employee->email)->not->toContain($creator->email);
    });
});
