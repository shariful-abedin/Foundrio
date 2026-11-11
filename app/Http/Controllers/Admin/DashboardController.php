<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\CompanyMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    /**
     * Super administrators get the company-wide overview including finances;
     * administrators get the same view narrowed to their own employees,
     * projects and tasks, without any financial figures.
     */
    public function __invoke(Request $request, CompanyMetrics $metrics): View
    {
        Gate::authorize('access-admin-panel');

        /** @var User $user */
        $user = $request->user();
        $tasks = Task::query()->visibleTo($user);
        $projects = Project::query()->visibleTo($user);

        $shared = [
            'user' => $user,
            'taskSummary' => $metrics->taskSummary($tasks),
            'tasksByStatus' => $metrics->tasksByStatus($tasks),
            'projectSummary' => $metrics->projectSummary($projects),
            'upcomingTasks' => Task::query()->visibleTo($user)->open()->with(['assignees', 'project'])->byUrgency()->limit(6)->get(),
            'inquirySummary' => $this->inquirySummary(),
            'recentInquiries' => Inquiry::query()->quoteRequests()->latest()->latest('id')->limit(6)->get(),
            'unreadNotificationCount' => $user->unreadNotifications()->count(),
        ];

        if ($user->isSuperAdmin()) {
            return view('admin.dashboard.super-admin', [
                ...$shared,
                'employeeCount' => User::query()->employees()->count(),
                'activeEmployeeCount' => User::query()->employees()->active()->count(),
                'adminCount' => User::query()->admins()->count(),
                'finances' => $metrics->financialSummary(),
                'monthlyFinancials' => $metrics->monthlyFinancials(6),
                'recentActivity' => ActivityLog::query()->with('user')->latest('id')->limit(8)->get(),
            ]);
        }

        return view('admin.dashboard.admin', [
            ...$shared,
            'team' => User::query()->managedBy($user)->employees()->withTaskStatistics()->orderBy('name')->limit(8)->get(),
            'employeeCount' => User::query()->managedBy($user)->employees()->count(),
        ]);
    }

    /**
     * @return array{total: int, new: int, unread: int, in_progress: int, completed: int}
     */
    private function inquirySummary(): array
    {
        $statusCounts = Inquiry::query()
            ->quoteRequests()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (int|string $count): int => (int) $count);

        return [
            'total' => $statusCounts->sum(),
            'new' => $statusCounts[InquiryStatus::New->value] ?? 0,
            'unread' => Inquiry::query()->quoteRequests()->whereNull('read_at')->count(),
            'in_progress' => $statusCounts[InquiryStatus::InProgress->value] ?? 0,
            'completed' => $statusCounts[InquiryStatus::Completed->value] ?? 0,
        ];
    }
}
