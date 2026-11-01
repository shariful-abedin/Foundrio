<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyProjectRequest;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Http\Requests\Admin\UpdateProjectRequest;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CompanyMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    /**
     * Projects the signed-in user may see, newest first, with their progress,
     * searchable by name, client or location and filterable by status and
     * (for super administrators) responsible administrator.
     */
    public function index(Request $request, CompanyMetrics $metrics): View
    {
        Gate::authorize('viewAny', Project::class);

        /** @var User $user */
        $user = $request->user();

        /** @var array{search?: string, status?: string, manager?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'status' => [Rule::enum(ProjectStatus::class)],
            'manager' => ['integer'],
        ])->valid();

        $search = $filters['search'] ?? '';
        $status = ProjectStatus::tryFrom($filters['status'] ?? '');
        $managerId = $user->isSuperAdmin() && isset($filters['manager']) ? (int) $filters['manager'] : null;

        $projects = Project::query()
            ->visibleTo($user)
            ->with('manager')
            ->withTaskProgress()
            ->withCount('members')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('client', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")))
            ->when($status, fn (Builder $query, ProjectStatus $status) => $query->where('status', $status))
            ->when($managerId, fn (Builder $query, int $managerId) => $query->where('manager_id', $managerId))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.projects.index', [
            'projects' => $projects,
            'summary' => $metrics->projectSummary(Project::query()->visibleTo($user)),
            'search' => $search,
            'status' => $status,
            'managerId' => $managerId,
            'statuses' => ProjectStatus::options(),
            'managers' => $user->isSuperAdmin() ? User::query()->admins()->orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Project::class);

        return view('admin.projects.create', $this->formOptions($request->user()));
    }

    /**
     * Create the project. An administrator becomes responsible for it; a
     * super administrator chooses who is.
     */
    public function store(StoreProjectRequest $request, ActivityLogger $logger): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $project = DB::transaction(function () use ($request, $actor): Project {
            $project = new Project($request->projectDetails());
            $project->slug = Project::uniqueSlug($project->name);
            $project->manager_id = $actor->isSuperAdmin() ? $request->validated('manager_id') : $actor->id;
            $project->created_by = $actor->id;
            $project->updated_by = $actor->id;
            $project->is_published = false;
            $this->recordCompletion($project);
            $project->save();

            $project->members()->sync(collect($request->memberIds())->mapWithKeys(fn (int $id): array => [$id => ['assigned_by' => $actor->id]])->all());

            return $project;
        });

        $logger->log(AuditEvent::ProjectCreated, "Created project {$project->reference()} “{$project->name}”", $project);

        return to_route('admin.projects.show', $project)->with('status', __('Project created.'));
    }

    /**
     * The project with its team, tasks, progress notes and, for super
     * administrators only, the money recorded against it.
     */
    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $user */
        $user = $request->user();

        $project = Project::query()
            ->withTaskProgress()
            ->with([
                'manager',
                'members' => fn ($members) => $members->with('employeeProfile')->orderBy('name'),
                'updates' => fn ($updates) => $updates->with('author')->latest()->latest('id'),
            ])
            ->findOrFail($project->id);

        $finances = null;

        if ($user->can('view-company-finances')) {
            $totals = FinancialTransaction::query()->whereBelongsTo($project)->toBase()
                ->selectRaw('type, sum(amount) as total')->groupBy('type')->pluck('total', 'type');
            $finances = ['revenue' => (float) ($totals['revenue'] ?? 0), 'expenses' => (float) ($totals['expense'] ?? 0)];
        }

        return view('admin.projects.show', [
            'project' => $project,
            'tasks' => Task::query()->whereBelongsTo($project)->with('assignees')->orderByRaw('case when completed_at is null then 0 else 1 end')->byUrgency()->get()
                ->each(fn (Task $task) => $task->setRelation('project', $project)),
            'finances' => $finances,
        ]);
    }

    public function edit(Request $request, Project $project): View
    {
        Gate::authorize('update', $project);

        return view('admin.projects.edit', [
            'project' => $project->load('members'),
            ...$this->formOptions($request->user(), $project),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project, ActivityLogger $logger): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $previousMemberIds = $project->members()->pluck('users.id')->sort()->values()->all();

        DB::transaction(function () use ($request, $project, $actor): void {
            $project->fill($request->projectDetails());

            if ($actor->isSuperAdmin()) {
                $project->manager_id = $request->validated('manager_id');
            }

            $project->updated_by = $actor->id;
            $this->recordCompletion($project);
            $project->save();

            $project->members()->sync(collect($request->memberIds())->mapWithKeys(fn (int $id): array => [$id => ['assigned_by' => $actor->id]])->all());
        });

        $logger->log(AuditEvent::ProjectUpdated, "Updated project {$project->reference()} “{$project->name}”", $project);

        $memberIds = collect($request->memberIds())->sort()->values()->all();

        if ($memberIds !== $previousMemberIds) {
            $logger->log(AuditEvent::ProjectTeamChanged, "Changed the team of project {$project->reference()}", $project, ['member_ids' => $memberIds, 'previous_member_ids' => $previousMemberIds]);
        }

        return to_route('admin.projects.show', $project)->with('status', __('Project saved.'));
    }

    /**
     * Soft delete the project. Its tasks stay on record and keep showing the
     * project's name.
     */
    public function destroy(DestroyProjectRequest $request, Project $project, ActivityLogger $logger): RedirectResponse
    {
        $project->delete();

        $logger->log(AuditEvent::ProjectDeleted, "Deleted project {$project->reference()} “{$project->name}”", $project);

        return to_route('admin.projects.index')->with('status', __('Project “:name” was deleted.', ['name' => $project->name]));
    }

    /**
     * A project marked completed gets today's date as its completion date,
     * unless it already has one.
     */
    private function recordCompletion(Project $project): void
    {
        if ($project->status === ProjectStatus::Completed && $project->completion_date === null) {
            $project->completion_date = now();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $user, ?Project $project = null): array
    {
        $memberIds = $project?->members->pluck('id')->all() ?? [];

        return [
            'categories' => ProjectCategory::options(),
            'statuses' => ProjectStatus::options(),
            'managers' => $user->isSuperAdmin() ? User::query()->admins()->active()->orderBy('name')->pluck('name', 'id')->all() : [],
            'employees' => User::query()
                ->where(fn (Builder $query) => $query->manageableBy($user)->active())
                ->orWhereIn('id', $memberIds)
                ->with('employeeProfile')
                ->orderBy('name')
                ->get(),
        ];
    }
}
