<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TaskPriority;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\CompanyMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    /**
     * Employee performance, project completion and task statistics for the
     * work the signed-in user can see. Financial reports are added for super
     * administrators only.
     */
    public function __invoke(Request $request, CompanyMetrics $metrics): View
    {
        Gate::authorize('view-reports');

        /** @var User $user */
        $user = $request->user();
        $canViewFinances = $user->can('view-company-finances');

        return view('admin.reports.index', [
            'taskSummary' => $metrics->taskSummary(Task::query()->visibleTo($user)),
            'tasksByStatus' => $metrics->tasksByStatus(Task::query()->visibleTo($user)),
            'openTasksByPriority' => $this->openTasksByPriority($user),
            'taskTrend' => $this->taskTrend($user, 6),
            'employees' => User::query()->manageableBy($user)->with('employeeProfile')->withTaskStatistics()->orderBy('name')->get(),
            'projects' => Project::query()->visibleTo($user)->with('manager')->withTaskProgress()->orderBy('status')->orderBy('name')->get(),
            'projectSummary' => $metrics->projectSummary(Project::query()->visibleTo($user)),
            'canViewFinances' => $canViewFinances,
            'finances' => $canViewFinances ? $metrics->financialSummary() : null,
            'monthlyFinancials' => $canViewFinances ? $metrics->monthlyFinancials(12) : collect(),
            'revenueByCategory' => $canViewFinances ? $metrics->totalsByCategory(TransactionType::Revenue) : collect(),
            'expensesByCategory' => $canViewFinances ? $metrics->totalsByCategory(TransactionType::Expense) : collect(),
        ]);
    }

    /**
     * @return array<string, int> priority label => open task count
     */
    private function openTasksByPriority(User $user): array
    {
        $counts = Task::query()->visibleTo($user)->open()->toBase()
            ->selectRaw('priority, count(*) as aggregate')
            ->groupBy('priority')
            ->pluck('aggregate', 'priority');

        return collect(TaskPriority::cases())
            ->mapWithKeys(fn (TaskPriority $priority): array => [$priority->label() => (int) ($counts[$priority->value] ?? 0)])
            ->all();
    }

    /**
     * Tasks created and tasks completed per month, oldest first.
     *
     * @return Collection<int, array{label: string, created: int, completed: int}>
     */
    private function taskTrend(User $user, int $months): Collection
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $created = Task::query()->visibleTo($user)->where('created_at', '>=', $start)->pluck('created_at')
            ->countBy(fn ($date): string => $date->format('Y-m'));
        $completed = Task::query()->visibleTo($user)->where('completed_at', '>=', $start)->pluck('completed_at')
            ->countBy(fn ($date): string => $date->format('Y-m'));

        return collect(range(0, $months - 1))->map(function (int $offset) use ($start, $created, $completed): array {
            $month = $start->copy()->addMonths($offset)->format('Y-m');

            return [
                'label' => $start->copy()->addMonths($offset)->format('M ’y'),
                'created' => $created->get($month, 0),
                'completed' => $completed->get($month, 0),
            ];
        });
    }
}
