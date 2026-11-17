<?php

/*
 * Tests for App\Http\Controllers\Admin\TaskController::formOptions: the
 * projects and employees offered on the task form. It is private, so it is
 * tested through the "new task" and "edit task" pages.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/TaskControllerFormOptionsTest.php
 */

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('TaskController::formOptions (private, via the task forms)', function () {
    // Expected: an administrator is offered only their own projects and their own active employees, sorted by name.
    it('offers an administrator only their own projects and active employees', function () {
        $administrator = User::factory()->admin()->create();
        $own = Project::factory()->managedBy($administrator)->create(['name' => 'Own Tower']);
        Project::factory()->managedBy(User::factory()->admin()->create())->create(['name' => 'Other Tower']);
        $zara = User::factory()->managedBy($administrator)->create(['name' => 'Zara Khan']);
        $arif = User::factory()->managedBy($administrator)->create(['name' => 'Arif Hossain']);
        User::factory()->managedBy($administrator)->inactive()->create();
        User::factory()->managedBy(User::factory()->admin()->create())->create();

        $this->actingAs($administrator)->get(route('admin.tasks.create'))
            ->assertViewHas('projects', [$own->id => 'Own Tower'])
            ->assertViewHas('employees', fn ($employees): bool => $employees->pluck('id')->all() === [$arif->id, $zara->id]);
    });

    // Expected: when editing, the task's current project (now someone else's) and its deactivated assignee are still offered.
    it('keeps the task\'s current project and assignees on the edit form', function () {
        $administrator = User::factory()->admin()->create();
        $departed = User::factory()->managedBy($administrator)->create();
        $othersProject = Project::factory()->managedBy(User::factory()->admin()->create())->create();
        $task = Task::factory()->assignedTo($departed)->create(['created_by' => $administrator->id, 'project_id' => $othersProject->id]);
        $departed->forceFill(['is_active' => false])->save();

        $this->actingAs($administrator)->get(route('admin.tasks.edit', $task))
            ->assertOk()
            ->assertViewHas('projects', fn (array $projects): bool => array_key_exists($othersProject->id, $projects))
            ->assertViewHas('employees', fn ($employees): bool => $employees->contains('id', $departed->id));
    });
});
