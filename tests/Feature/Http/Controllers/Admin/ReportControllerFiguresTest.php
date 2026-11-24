<?php

/*
 * Tests for App\Http\Controllers\Admin\ReportController: who may open the reports,
 * which figures each administrator role gets, the open tasks by priority and the
 * monthly task trend (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/ReportControllerFiguresTest.php
 */

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ReportController::__invoke', function () {
    // Expected: an administrator gets no financial figures (canViewFinances false,
    // finances null, empty monthly and category lists); a super administrator gets them,
    // with 12 months of figures.
    it('adds the financial reports for super administrators only', function () {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewHas('canViewFinances', false)
            ->assertViewHas('finances', null)
            ->assertViewHas('monthlyFinancials', fn ($months): bool => $months->isEmpty())
            ->assertViewHas('revenueByCategory', fn ($totals): bool => $totals->isEmpty())
            ->assertViewHas('expensesByCategory', fn ($totals): bool => $totals->isEmpty());

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewHas('canViewFinances', true)
            ->assertViewHas('finances', fn ($finances): bool => is_array($finances))
            ->assertViewHas('monthlyFinancials', fn ($months): bool => $months->count() === 12);
    });

    // Expected: an administrator's report lists only their own employee ("Mine") and their
    // own project ("My Project"), not another administrator's.
    it('limits an administrator\'s report to their own employees and projects', function () {
        $administrator = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        User::factory()->managedBy($administrator)->create(['name' => 'Mine']);
        User::factory()->managedBy($other)->create(['name' => 'Theirs']);
        Project::factory()->managedBy($administrator)->create(['name' => 'My Project']);
        Project::factory()->managedBy($other)->create(['name' => 'Their Project']);

        $this->actingAs($administrator)->get(route('admin.reports.index'))
            ->assertViewHas('employees', fn ($employees): bool => $employees->pluck('name')->all() === ['Mine'])
            ->assertViewHas('projects', fn ($projects): bool => $projects->pluck('name')->all() === ['My Project']);
    });

    // Expected: an employee gets 403 Forbidden.
    it('is closed to employees', function () {
        $this->actingAs(User::factory()->employee()->create())->get(route('admin.reports.index'))->assertForbidden();
    });
});

describe('ReportController::openTasksByPriority (private, via the reports page)', function () {
    // Expected: open tasks are counted per priority in the order Low, Medium, High,
    // Urgent: Low 1, Medium 2, High 0, Urgent 1; the completed and approved tasks are not
    // counted.
    it('counts open tasks per priority, including priorities with none', function () {
        Task::factory()->create(['priority' => TaskPriority::Low]);
        Task::factory()->count(2)->create(['priority' => TaskPriority::Medium]);
        Task::factory()->status(TaskStatus::RevisionRequired)->create(['priority' => TaskPriority::Urgent]);
        Task::factory()->status(TaskStatus::Completed)->create(['priority' => TaskPriority::High]);
        Task::factory()->status(TaskStatus::Approved)->create(['priority' => TaskPriority::Urgent]);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.reports.index'))
            ->assertViewHas('openTasksByPriority', fn (array $counts): bool => $counts === ['Low' => 1, 'Medium' => 2, 'High' => 0, 'Urgent' => 1]);
    });

    // Expected: an administrator's counts include only their own tasks: High 1, and 0
    // for the other administrator's two Urgent tasks.
    it('counts only the tasks the administrator can see', function () {
        $administrator = User::factory()->admin()->create();
        Task::factory()->create(['priority' => TaskPriority::High, 'created_by' => $administrator->id]);
        Task::factory()->count(2)->create(['priority' => TaskPriority::Urgent]);

        $this->actingAs($administrator)->get(route('admin.reports.index'))
            ->assertViewHas('openTasksByPriority', ['Low' => 0, 'Medium' => 0, 'High' => 1, 'Urgent' => 0]);
    });
});

describe('ReportController::taskTrend (private, via the reports page)', function () {
    // Expected: on 15 Nov 2026 the trend covers Jun ’26 to Nov ’26, oldest first, with
    // tasks created (Jun 1, Aug 1, Nov 2) and completed (Aug 1, Nov 1) per month; a task
    // from May is outside the six months and not counted.
    it('counts tasks created and completed in each of the last six months', function () {
        $this->travelTo('2026-11-15 12:00:00');
        Task::factory()->create(['created_at' => '2026-05-20 09:00:00']);
        Task::factory()->create(['created_at' => '2026-06-03 09:00:00']);
        Task::factory()->status(TaskStatus::Completed)->create(['created_at' => '2026-08-02 09:00:00', 'completed_at' => '2026-08-25 09:00:00']);
        Task::factory()->create(['created_at' => '2026-11-01 09:00:00']);
        Task::factory()->status(TaskStatus::Approved)->create(['created_at' => '2026-11-10 09:00:00', 'completed_at' => '2026-11-12 09:00:00']);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.reports.index'))
            ->assertViewHas('taskTrend', fn ($trend): bool => $trend->all() === [
                ['label' => 'Jun ’26', 'created' => 1, 'completed' => 0],
                ['label' => 'Jul ’26', 'created' => 0, 'completed' => 0],
                ['label' => 'Aug ’26', 'created' => 1, 'completed' => 1],
                ['label' => 'Sep ’26', 'created' => 0, 'completed' => 0],
                ['label' => 'Oct ’26', 'created' => 0, 'completed' => 0],
                ['label' => 'Nov ’26', 'created' => 2, 'completed' => 1],
            ]);
    });

    // Expected: an administrator's trend counts only their own task (Nov: created 1,
    // completed 1); the other administrator's three tasks this month are not counted.
    it('counts only the tasks the administrator can see', function () {
        $this->travelTo('2026-11-15 12:00:00');
        $administrator = User::factory()->admin()->create();
        Task::factory()->status(TaskStatus::Completed)->create(['created_by' => $administrator->id, 'created_at' => '2026-11-02 09:00:00', 'completed_at' => '2026-11-03 09:00:00']);
        Task::factory()->count(3)->status(TaskStatus::Completed)->create(['created_at' => '2026-11-02 09:00:00', 'completed_at' => '2026-11-03 09:00:00']);

        $this->actingAs($administrator)->get(route('admin.reports.index'))
            ->assertViewHas('taskTrend', fn ($trend): bool => $trend->last() === ['label' => 'Nov ’26', 'created' => 1, 'completed' => 1]
                && $trend->sum('created') === 1);
    });
});
