<?php

/*
 * Tests for App\Http\Controllers\Admin\EmployeeController::show: the profile page of
 * one employee, with their tasks, projects and recent activity (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerShowTest.php
 */

use App\Enums\AuditEvent;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('EmployeeController::show', function () {
    // Expected: the profile address of an administrator's or a super administrator's
    // account answers 404 Not Found; only employees have a profile page.
    it('reports accounts that are not employees as not found', function () {
        $superAdmin = User::factory()->superAdmin()->create();
        $administrator = User::factory()->admin()->create();

        $this->actingAs($superAdmin)->get("/admin/employees/{$administrator->id}")->assertNotFound();
        $this->actingAs($superAdmin)->get("/admin/employees/{$superAdmin->id}")->assertNotFound();
    });

    // Expected: unfinished tasks come first, nearest deadline first ("Due Monday",
    // "Due Friday"), and the finished task comes last even though its deadline was
    // earliest.
    it('lists unfinished tasks first, then finished ones', function () {
        $this->freezeTime();
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create();
        Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create(['title' => 'Done long ago', 'deadline' => now()->subWeek()]);
        Task::factory()->assignedTo($employee)->create(['title' => 'Due Friday', 'deadline' => now()->addDays(5)]);
        Task::factory()->assignedTo($employee)->create(['title' => 'Due Monday', 'deadline' => now()->addDay()]);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.employees.show', $employee))
            ->assertViewHas('tasks', fn ($tasks): bool => $tasks->pluck('title')->all() === ['Due Monday', 'Due Friday', 'Done long ago']);
    });

    // Expected: of the employee's 11 tasks only 10 are listed, and another employee's task
    // never appears.
    it('lists at most ten of the employee\'s own tasks', function () {
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create();
        Task::factory()->count(11)->assignedTo($employee)->create();
        Task::factory()->assignedTo(User::factory()->employee()->create())->create(['title' => 'Someone else\'s task']);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.employees.show', $employee))
            ->assertViewHas('tasks', fn ($tasks): bool => $tasks->count() === 10 && ! $tasks->contains('title', 'Someone else\'s task'));
    });

    // Expected: the recent activity holds the employee's 8 newest entries, newest first
    // ("Step 9" down to "Step 2"), never another user's entry; the projects are listed
    // by name ("Alpha Tower" before "Zeta Plaza").
    it('shows the employee\'s own eight newest activity entries and their projects by name', function () {
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create();
        foreach (range(1, 9) as $step) {
            ActivityLog::query()->create(['user_id' => $employee->id, 'event' => AuditEvent::TaskStatusChanged, 'description' => "Step {$step}"]);
        }
        ActivityLog::query()->create(['user_id' => User::factory()->employee()->create()->id, 'event' => AuditEvent::TaskStatusChanged, 'description' => 'Other person']);
        foreach (['Zeta Plaza', 'Alpha Tower'] as $name) {
            Project::factory()->create(['name' => $name])->members()->attach($employee->id);
        }

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.employees.show', $employee))
            ->assertViewHas('recentActivity', fn ($entries): bool => $entries->pluck('description')->all() === [
                'Step 9', 'Step 8', 'Step 7', 'Step 6', 'Step 5', 'Step 4', 'Step 3', 'Step 2',
            ])
            ->assertViewHas('employee', fn (User $shown): bool => $shown->projects->pluck('name')->all() === ['Alpha Tower', 'Zeta Plaza']);
    });
});
