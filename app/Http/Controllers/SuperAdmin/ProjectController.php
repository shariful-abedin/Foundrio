<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Enums\ProjectStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\CompanyMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Every company project with its progress, money and oversight history.
 */
class ProjectController extends Controller
{
    public function index(Request $request, CompanyMetrics $metrics): View
    {
        Gate::authorize('viewAny', Project::class);

        /** @var array{search?: string, status?: string, manager?: string, approval?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'status' => [Rule::enum(ProjectStatus::class)],
            'manager' => ['regex:/^(none|[0-9]+)$/'],
            'approval' => [Rule::in(['pending', 'approved'])],
        ])->valid();

        $search = $filters['search'] ?? '';
        $status = ProjectStatus::tryFrom($filters['status'] ?? '');
        $manager = $filters['manager'] ?? null;
        $approval = $filters['approval'] ?? null;

        $projects = Project::query()
            ->with(['manager', 'approver'])
            ->withTaskProgress()
            ->withCount('members')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('client', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")))
            ->when($status, fn (Builder $query, ProjectStatus $status) => $query->where('status', $status))
            ->when($manager === 'none', fn (Builder $query) => $query->whereNull('manager_id'))
            ->when($manager !== null && $manager !== 'none', fn (Builder $query) => $query->where('manager_id', (int) $manager))
            ->when($approval === 'pending', fn (Builder $query) => $query->awaitingApproval())
            ->when($approval === 'approved', fn (Builder $query) => $query->whereNotNull('approved_at'))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('super-admin.projects.index', [
            'projects' => $projects,
            'summary' => $metrics->projectSummary(Project::query()),
            'awaitingApproval' => Project::query()->awaitingApproval()->count(),
            'search' => $search,
            'status' => $status,
            'manager' => $manager,
            'approval' => $approval,
            'statuses' => ProjectStatus::options(),
            'managers' => ['none' => 'No administrator'] + User::query()->admins()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function show(Project $project): View
    {
        Gate::authorize('oversee', $project);

        $project = Project::query()
            ->withTaskProgress()
            ->with([
                'manager', 'approver', 'creator',
                'members' => fn ($members) => $members->with('employeeProfile')->orderBy('name'),
                'updates' => fn ($updates) => $updates->with('author')->latest()->latest('id')->limit(10),
            ])
            ->findOrFail($project->id);

        $totals = FinancialTransaction::query()->whereBelongsTo($project)->toBase()
            ->selectRaw('type, sum(amount) as total')->groupBy('type')->pluck('total', 'type');
        $expenses = (float) ($totals[TransactionType::Expense->value] ?? 0);
        $budget = $project->budget === null ? null : (float) $project->budget;

        return view('super-admin.projects.show', [
            'project' => $project,
            'finances' => [
                'budget' => $budget,
                'revenue' => (float) ($totals[TransactionType::Revenue->value] ?? 0),
                'expenses' => $expenses,
                'utilization' => $budget !== null && $budget > 0 ? (int) round($expenses / $budget * 100) : null,
            ],
            'taskCounts' => app(CompanyMetrics::class)->taskSummary(Task::query()->whereBelongsTo($project)),
            'tasks' => Task::query()->whereBelongsTo($project)->with('assignees')->orderByRaw('case when completed_at is null then 0 else 1 end')->byUrgency()->limit(12)->get(),
            'oversight' => ActivityLog::query()
                ->with('user')
                ->where('subject_type', $project->getMorphClass())
                ->where('subject_id', $project->id)
                ->whereIn('event', [AuditEvent::ProjectCreated, AuditEvent::ProjectApproved, AuditEvent::ProjectReassigned, AuditEvent::ProjectOverridden, AuditEvent::ProjectClosed, AuditEvent::ProjectUpdated])
                ->latest('id')
                ->limit(10)
                ->get(),
            'statuses' => ProjectStatus::options(),
            'managers' => User::query()->admins()->active()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
