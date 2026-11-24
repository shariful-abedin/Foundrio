<?php

/*
 * Tests for App\Http\Controllers\Employee\DashboardController: what the employee's
 * own dashboard lists (upcoming tasks, current projects, latest notifications)
 * (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Employee/DashboardControllerWorkTest.php
 */

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('DashboardController::__invoke', function () {
    // Expected: "upcoming tasks" holds the employee's six open tasks with the nearest
    // deadlines, nearest first; their finished task and another employee's task are left
    // out although their deadlines are earlier.
    it('lists at most six of the employee\'s own open tasks, nearest deadline first', function () {
        $this->freezeTime();
        $employee = User::factory()->employee()->create();
        foreach (range(1, 7) as $day) {
            Task::factory()->assignedTo($employee)->create(['title' => "Day {$day}", 'deadline' => now()->addDays($day)]);
        }
        Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create(['title' => 'Finished', 'deadline' => now()->addHour()]);
        Task::factory()->assignedTo(User::factory()->employee()->create())->create(['title' => 'Colleague', 'deadline' => now()->addHour()]);

        $this->actingAs($employee)->get(route('employee.dashboard'))
            ->assertOk()
            ->assertViewHas('upcomingTasks', fn ($tasks): bool => $tasks->pluck('title')->all() === ['Day 1', 'Day 2', 'Day 3', 'Day 4', 'Day 5', 'Day 6']);
    });

    // Expected: the current projects are the unfinished ones the employee is on (as a team
    // member or through a task), by name: "Alpha" with 2 of the employee's open tasks and
    // "Beta" with 0; the completed project and a project they are not on are left out.
    it('lists the unfinished projects the employee is involved in, with their own open task count', function () {
        $employee = User::factory()->employee()->create();
        $alpha = Project::factory()->create(['name' => 'Alpha']);
        $beta = Project::factory()->create(['name' => 'Beta']);
        $finished = Project::factory()->status(ProjectStatus::Completed)->create(['name' => 'Finished']);
        Project::factory()->create(['name' => 'Not involved']);
        $beta->members()->attach($employee->id);
        $finished->members()->attach($employee->id);
        Task::factory()->count(2)->assignedTo($employee)->create(['project_id' => $alpha->id]);
        Task::factory()->status(TaskStatus::Approved)->assignedTo($employee)->create(['project_id' => $alpha->id]);
        Task::factory()->assignedTo(User::factory()->employee()->create())->create(['project_id' => $alpha->id]);

        $this->actingAs($employee)->get(route('employee.dashboard'))
            ->assertViewHas('currentProjects', fn ($projects): bool => $projects->pluck('my_open_tasks_count', 'name')->all() === ['Alpha' => 2, 'Beta' => 0]);
    });

    // Expected: of the employee's 6 notifications only the 5 newest are shown, newest
    // first, and a colleague's notification never appears.
    it('shows the employee\'s five newest notifications', function () {
        $employee = User::factory()->employee()->create();
        $colleague = User::factory()->employee()->create();
        $task = Task::factory()->create();
        foreach (range(1, 6) as $minute) {
            $this->travel(1)->minutes();
            $employee->notify(new TaskAssigned($task, $task->creator));
        }
        $colleague->notify(new TaskAssigned($task, $task->creator));

        $this->actingAs($employee)->get(route('employee.dashboard'))
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->count() === 5
                && $notifications->every(fn ($notification): bool => $notification->notifiable_id === $employee->id)
                && $notifications->first()->created_at->gt($notifications->last()->created_at));
    });
});
