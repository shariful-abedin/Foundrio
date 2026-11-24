<?php

/*
 * Tests for App\Http\Controllers\Admin\ProjectController::index and ::show: the project
 * list with its search and filters, and the page for one project (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerIndexShowTest.php
 */

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ProjectController::index', function () {
    // Expected: "Banani" finds the project by its location and "Rahman" by its client;
    // the "completed" status filter keeps only the completed project.
    it('searches by name, client or location and filters by status', function () {
        $superAdmin = User::factory()->superAdmin()->create();
        Project::factory()->create(['name' => 'Lakeview Residence', 'client' => 'Rahman Holdings', 'location' => 'Gulshan, Dhaka']);
        Project::factory()->status(ProjectStatus::Completed)->create(['name' => 'Banani Tower', 'client' => 'Karim Group', 'location' => 'Banani, Dhaka']);
        Project::factory()->create(['name' => 'Riverside Office', 'client' => 'Delta Ltd', 'location' => 'Chattogram']);

        $names = fn (array $query): array => $this->actingAs($superAdmin)->get(route('admin.projects.index', $query))
            ->viewData('projects')->pluck('name')->all();

        expect($names(['search' => 'Banani']))->toBe(['Banani Tower'])
            ->and($names(['search' => 'Rahman']))->toBe(['Lakeview Residence'])
            ->and($names(['status' => 'completed']))->toBe(['Banani Tower']);
    });

    // Expected: a super administrator filtering by manager sees only that
    // administrator's project; an administrator's "manager" filter is ignored
    // (managerId stays null) and they still see only their own project.
    it('lets only super administrators filter by responsible administrator', function () {
        $first = User::factory()->admin()->create();
        $second = User::factory()->admin()->create();
        Project::factory()->managedBy($first)->create(['name' => 'First\'s project']);
        Project::factory()->managedBy($second)->create(['name' => 'Second\'s project']);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.projects.index', ['manager' => $first->id]))
            ->assertViewHas('managerId', $first->id)
            ->assertViewHas('projects', fn ($page): bool => $page->pluck('name')->all() === ['First\'s project']);

        $this->actingAs($second)->get(route('admin.projects.index', ['manager' => $first->id]))
            ->assertViewHas('managerId', null)
            ->assertViewHas('managers', [])
            ->assertViewHas('projects', fn ($page): bool => $page->pluck('name')->all() === ['Second\'s project']);
    });

    // Expected: 13 projects give 12 on page 1, newest first ("Project 13" … "Project 2"),
    // and the oldest ("Project 1") alone on page 2.
    it('shows twelve projects per page, newest first', function () {
        $superAdmin = User::factory()->superAdmin()->create();
        foreach (range(1, 13) as $number) {
            Project::factory()->create(['name' => "Project {$number}"]);
        }

        $this->actingAs($superAdmin)->get(route('admin.projects.index'))
            ->assertViewHas('projects', fn ($page): bool => $page->count() === 12
                && $page->first()->name === 'Project 13'
                && $page->last()->name === 'Project 2');
        $this->actingAs($superAdmin)->get(route('admin.projects.index', ['page' => 2]))
            ->assertViewHas('projects', fn ($page): bool => $page->pluck('name')->all() === ['Project 1']);
    });
});

describe('ProjectController::show', function () {
    // Expected: unfinished tasks come first by deadline ("Pour slab", "Fit windows"),
    // then the finished one ("Survey site"), and each task points back to this project.
    it('lists the project\'s unfinished tasks before finished ones', function () {
        $this->freezeTime();
        $administrator = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($administrator)->create();
        Task::factory()->status(TaskStatus::Approved)->create(['title' => 'Survey site', 'project_id' => $project->id, 'deadline' => now()->subMonth()]);
        Task::factory()->create(['title' => 'Fit windows', 'project_id' => $project->id, 'deadline' => now()->addWeeks(2)]);
        Task::factory()->create(['title' => 'Pour slab', 'project_id' => $project->id, 'deadline' => now()->addDay()]);
        Task::factory()->create(['title' => 'Other project task']);

        $this->actingAs($administrator)->get(route('admin.projects.show', $project))
            ->assertViewHas('tasks', fn ($tasks): bool => $tasks->pluck('title')->all() === ['Pour slab', 'Fit windows', 'Survey site']
                && $tasks->every(fn (Task $task): bool => $task->project->is($project)));
    });

    // Expected: the super administrator sees revenue 700000 (500000 + 200000) and expenses
    // 300000 for this project only, ignoring another project's 999000; the responsible
    // administrator gets no figures (null).
    it('adds up this project\'s revenue and expenses for super administrators only', function () {
        $administrator = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($administrator)->create();
        FinancialTransaction::factory()->revenue(500000)->create(['project_id' => $project->id]);
        FinancialTransaction::factory()->revenue(200000)->create(['project_id' => $project->id]);
        FinancialTransaction::factory()->expense(300000)->create(['project_id' => $project->id]);
        FinancialTransaction::factory()->revenue(999000)->create(['project_id' => Project::factory()->create()->id]);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.projects.show', $project))
            ->assertViewHas('finances', ['revenue' => 700000.0, 'expenses' => 300000.0]);
        $this->actingAs($administrator)->get(route('admin.projects.show', $project))
            ->assertViewHas('finances', null);
    });

    // Expected: team members are listed by name ("Anika", "Zahid") and the updates newest
    // first ("Second update" before "First update").
    it('lists the team by name and the updates newest first', function () {
        $this->freezeTime();
        $project = Project::factory()->create();
        $project->members()->attach([
            User::factory()->employee()->create(['name' => 'Zahid'])->id,
            User::factory()->employee()->create(['name' => 'Anika'])->id,
        ]);
        ProjectUpdate::factory()->create(['project_id' => $project->id, 'body' => 'First update', 'created_at' => now()->subDay()]);
        ProjectUpdate::factory()->create(['project_id' => $project->id, 'body' => 'Second update', 'created_at' => now()]);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.projects.show', $project))
            ->assertViewHas('project', fn (Project $shown): bool => $shown->members->pluck('name')->all() === ['Anika', 'Zahid']
                && $shown->updates->pluck('body')->all() === ['Second update', 'First update']);
    });
});
