<?php

/*
 * Tests for App\Services\CompanyMetrics: the task, project and money totals on the
 * dashboards.
 *
 * Run: php artisan test tests/Feature/Services/CompanyMetricsTest.php
 */

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\CompanyMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('CompanyMetrics::taskSummary', function () {
    // Expected: total 5, open 3, in progress 1, done 2, overdue 2.
    it('counts open, in-progress, finished and overdue tasks in one pass', function () {
        $this->freezeTime();
        Task::factory()->status(TaskStatus::Pending)->create(['deadline' => now()->addDay()]);
        Task::factory()->status(TaskStatus::InProgress)->create(['deadline' => now()->subDay()]);
        Task::factory()->status(TaskStatus::RevisionRequired)->create(['deadline' => now()->subHour()]);
        Task::factory()->status(TaskStatus::Completed)->create(['deadline' => now()->subWeek()]);
        Task::factory()->status(TaskStatus::Approved)->create(['deadline' => now()->addDay()]);

        expect((new CompanyMetrics)->taskSummary(Task::query()))->toBe([
            'total' => 5,
            'open' => 3,
            'in_progress' => 1,
            'done' => 2,
            'overdue' => 2,
        ]);
    });

    // Expected: 2 for one admin's tasks; all zeros for an empty query.
    it('counts only the tasks in the query it is given, and zeros when there are none', function () {
        $administrator = User::factory()->admin()->create();
        Task::factory()->count(2)->create(['created_by' => $administrator->id]);
        Task::factory()->count(3)->create();

        $metrics = new CompanyMetrics;

        expect($metrics->taskSummary(Task::query()->where('created_by', $administrator->id))['total'])->toBe(2)
            ->and($metrics->taskSummary(Task::query()->whereRaw('1 = 0')))->toBe(['total' => 0, 'open' => 0, 'in_progress' => 0, 'done' => 0, 'overdue' => 0]);
    });

    // Expected: the original query still counts 2 tasks afterwards.
    it('leaves the query it was given unchanged', function () {
        Task::factory()->count(2)->create();
        $query = Task::query();

        (new CompanyMetrics)->taskSummary($query);

        expect($query->count())->toBe(2);
    });
});

describe('CompanyMetrics::tasksByStatus', function () {
    // Expected: pending 0, in_progress 2, completed 0, revision_required 0, approved 1.
    it('lists every status in order, including those with no tasks', function () {
        Task::factory()->count(2)->status(TaskStatus::InProgress)->create();
        Task::factory()->status(TaskStatus::Approved)->create();

        expect((new CompanyMetrics)->tasksByStatus(Task::query()))->toBe([
            'pending' => 0,
            'in_progress' => 2,
            'completed' => 0,
            'revision_required' => 0,
            'approved' => 1,
        ]);
    });

    // Expected: pending 1 for the chosen project (not 5).
    it('counts only the tasks in the query it is given', function () {
        $project = Project::factory()->create();
        Task::factory()->status(TaskStatus::Pending)->create(['project_id' => $project->id]);
        Task::factory()->count(4)->status(TaskStatus::Pending)->create();

        expect((new CompanyMetrics)->tasksByStatus(Task::query()->where('project_id', $project->id))['pending'])->toBe(1);
    });
});

describe('CompanyMetrics::projectSummary', function () {
    // Expected: total 7, pending 1, ongoing 3, completed 3.
    it('groups design and construction together as ongoing', function () {
        Project::factory()->status(ProjectStatus::Pending)->create();
        Project::factory()->count(2)->status(ProjectStatus::InDesign)->create();
        Project::factory()->status(ProjectStatus::UnderConstruction)->create();
        Project::factory()->count(3)->status(ProjectStatus::Completed)->create();

        expect((new CompanyMetrics)->projectSummary(Project::query()))->toBe([
            'total' => 7,
            'pending' => 1,
            'ongoing' => 3,
            'completed' => 3,
        ]);
    });

    // Expected: every count is 0.
    it('answers zeros when the query has no projects', function () {
        expect((new CompanyMetrics)->projectSummary(Project::query()))->toBe(['total' => 0, 'pending' => 0, 'ongoing' => 0, 'completed' => 0]);
    });
});

describe('CompanyMetrics::decimal (private, via financialSummary)', function () {
    // Expected: 0.10 + 0.20 revenue minus 0.30 expenses gives exactly "0.30", "0.30"
    // and "0.00".
    it('adds money exactly to two decimal places, without floating-point drift', function () {
        FinancialTransaction::factory()->revenue('0.10')->create();
        FinancialTransaction::factory()->revenue('0.20')->create();
        FinancialTransaction::factory()->expense('0.30')->create();

        expect((new CompanyMetrics)->financialSummary())->toBe([
            'revenue' => '0.30',
            'expenses' => '0.30',
            'balance' => '0.00',
        ]);
    });

    // Expected: "0.00" everywhere with no data; later revenue "1000.00", expenses
    // "1150.50", balance "-150.50".
    it('shows 0.00 with no transactions and a negative balance when spending exceeds income', function () {
        $metrics = new CompanyMetrics;
        $empty = $metrics->financialSummary();

        FinancialTransaction::factory()->revenue('1000')->create();
        FinancialTransaction::factory()->expense('1150.50')->create();

        expect($empty)->toBe(['revenue' => '0.00', 'expenses' => '0.00', 'balance' => '0.00'])
            ->and($metrics->financialSummary())->toBe(['revenue' => '1000.00', 'expenses' => '1150.50', 'balance' => '-150.50']);
    });
});
