<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Enums\ProjectStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\CompanyMetrics;
use App\Services\SuperAdmin\FinanceAnalytics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    /**
     * The company at a glance: headcount, projects, money, progress, what
     * needs attention and the latest activity. Every figure is read from the
     * database when the page loads.
     */
    public function __invoke(Request $request, CompanyMetrics $metrics, FinanceAnalytics $finance): View
    {
        Gate::authorize('access-super-admin-panel');

        /** @var User $user */
        $user = $request->user();

        $monthlyFrom = now()->startOfMonth()->subMonths(11);
        $monthly = $finance->monthly($monthlyFrom, now());
        $taskSummary = $metrics->taskSummary(Task::query());
        $budgets = $finance->projectBudgets();

        return view('super-admin.dashboard', [
            'user' => $user,
            'headcount' => [
                'employees' => User::query()->employees()->count(),
                'active_employees' => User::query()->employees()->active()->count(),
                'admins' => User::query()->admins()->count(),
                'active_admins' => User::query()->admins()->active()->count(),
            ],
            'projectSummary' => $metrics->projectSummary(Project::query()),
            'projectsByStatus' => $this->projectsByStatus(),
            'taskSummary' => $taskSummary,
            'finances' => $finance->summary(),
            'monthly' => $monthly,
            'thisMonth' => $monthly->last(),
            'expenseCategories' => $finance->byCategory(TransactionType::Expense, $monthlyFrom)->take(5),
            'activeProjects' => Project::query()
                ->ongoing()
                ->with('manager')
                ->withTaskProgress()
                ->orderByRaw('case when due_date is null then 1 else 0 end')
                ->orderBy('due_date')
                ->limit(6)
                ->get(),
            'attention' => $this->attention($user, $taskSummary['overdue'], $budgets->where('over_budget', true)->count()),
            'recentActivity' => ActivityLog::query()->with('user')->latest('id')->limit(8)->get(),
        ]);
    }

    /**
     * @return array<string, int> status value => count, every status included
     */
    private function projectsByStatus(): array
    {
        $counts = Project::query()->toBase()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return collect(ProjectStatus::cases())
            ->mapWithKeys(fn (ProjectStatus $status): array => [$status->value => (int) ($counts[$status->value] ?? 0)])
            ->all();
    }

    /**
     * Items that need a Super Admin's decision, most urgent first. Only items
     * with something to act on are returned.
     *
     * @return list<array{label: string, detail: string, count: int, url: string, tone: string, icon: string}>
     */
    private function attention(User $user, int $overdueTasks, int $overBudgetProjects): array
    {
        $items = [
            [
                'label' => 'Projects awaiting approval',
                'detail' => 'Created by administrators and not signed off yet.',
                'count' => Project::query()->awaitingApproval()->count(),
                'url' => route('super-admin.projects.index', ['approval' => 'pending']),
                'tone' => 'warning',
                'icon' => 'folder',
            ],
            [
                'label' => 'Projects over budget',
                'detail' => 'Recorded spending exceeds the approved budget.',
                'count' => $overBudgetProjects,
                'url' => route('super-admin.finance.index').'#budgets',
                'tone' => 'danger',
                'icon' => 'wallet',
            ],
            [
                'label' => 'Overdue tasks',
                'detail' => 'Open tasks past their deadline across all teams.',
                'count' => $overdueTasks,
                'url' => route('super-admin.tasks.index', ['state' => 'overdue']),
                'tone' => 'danger',
                'icon' => 'tasks',
            ],
            [
                'label' => 'Failed sign-ins in the last 24 hours',
                'detail' => 'Wrong passwords or refused accounts.',
                'count' => ActivityLog::query()->where('event', AuditEvent::LoginFailed)->where('created_at', '>=', now()->subDay())->count(),
                'url' => route('super-admin.security.index'),
                'tone' => 'warning',
                'icon' => 'shield',
            ],
            [
                'label' => 'Blocked accounts',
                'detail' => 'Staff who cannot sign in until unblocked.',
                'count' => User::query()->staff()->blocked()->count(),
                'url' => route('super-admin.security.index', ['status' => 'blocked']),
                'tone' => 'neutral',
                'icon' => 'alert',
            ],
            [
                'label' => 'Unread notifications',
                'detail' => 'Security alerts and approval requests for you.',
                'count' => $user->unreadNotifications()->count(),
                'url' => route('super-admin.notifications.index'),
                'tone' => 'info',
                'icon' => 'bell',
            ],
        ];

        return array_values(array_filter($items, fn (array $item): bool => $item['count'] > 0));
    }
}
