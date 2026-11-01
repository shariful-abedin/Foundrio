<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Concerns\RendersTaskPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyTaskRequest;
use App\Http\Requests\Admin\StoreTaskRequest;
use App\Http\Requests\Admin\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CompanyMetrics;
use App\Services\TaskWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    use RendersTaskPage;

    /**
     * Tasks the signed-in user is responsible for: open work first, nearest
     * deadline first. Searchable by title or reference and filterable by
     * status, priority, project, employee and overdue.
     */
    public function index(Request $request, CompanyMetrics $metrics): View
    {
        Gate::authorize('viewAny', Task::class);

        /** @var User $user */
        $user = $request->user();

        /** @var array{search?: string, status?: string, priority?: string, project?: string, employee?: string, overdue?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'status' => [Rule::enum(TaskStatus::class)],
            'priority' => [Rule::enum(TaskPriority::class)],
            'project' => ['integer'],
            'employee' => ['integer'],
            'overdue' => ['boolean'],
        ])->valid();

        $search = $filters['search'] ?? '';
        $status = TaskStatus::tryFrom($filters['status'] ?? '');
        $priority = TaskPriority::tryFrom($filters['priority'] ?? '');
        $projectId = isset($filters['project']) ? (int) $filters['project'] : null;
        $employeeId = isset($filters['employee']) ? (int) $filters['employee'] : null;
        $onlyOverdue = (bool) ($filters['overdue'] ?? false);
        // "T-0042", "0042" and "42" all find task 42.
        $searchedId = preg_match('/^(?:T-)?0*(\d+)$/i', $search, $matches) === 1 ? (int) $matches[1] : null;

        $tasks = Task::query()
            ->visibleTo($user)
            ->with(['assignees', 'project', 'creator'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('title', 'like', "%{$search}%")
                ->when($searchedId, fn (Builder $query, int $id) => $query->orWhereKey($id))))
            ->when($status, fn (Builder $query, TaskStatus $status) => $query->where('status', $status))
            ->when($priority, fn (Builder $query, TaskPriority $priority) => $query->where('priority', $priority))
            ->when($projectId, fn (Builder $query, int $projectId) => $query->where('project_id', $projectId))
            ->when($employeeId, fn (Builder $query, int $employeeId) => $query->whereHas('assignees', fn (Builder $assignees) => $assignees->whereKey($employeeId)))
            ->when($onlyOverdue, fn (Builder $query) => $query->overdue())
            ->orderByRaw('case when completed_at is null then 0 else 1 end')
            ->byUrgency()
            ->paginate(15)
            ->withQueryString();

        return view('admin.tasks.index', [
            'tasks' => $tasks,
            'summary' => $metrics->taskSummary(Task::query()->visibleTo($user)),
            'search' => $search,
            'status' => $status,
            'priority' => $priority,
            'projectId' => $projectId,
            'employeeId' => $employeeId,
            'onlyOverdue' => $onlyOverdue,
            'statuses' => TaskStatus::options(),
            'priorities' => TaskPriority::options(),
            'projects' => Project::query()->visibleTo($user)->orderBy('name')->pluck('name', 'id')->all(),
            'employees' => User::query()->manageableBy($user)->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Task::class);

        return view('admin.tasks.create', [
            ...$this->formOptions($request->user()),
            'selectedProjectId' => $request->integer('project') ?: null,
            'selectedEmployeeId' => $request->integer('employee') ?: null,
        ]);
    }

    /**
     * Assign a new task. The employee sees it on their dashboard straight
     * away and gets a notification.
     */
    public function store(StoreTaskRequest $request, TaskWorkflow $workflow): RedirectResponse
    {
        $task = $workflow->create($request->user(), $request->taskDetails(), $request->assignee(), $request->project());

        return to_route('admin.tasks.show', $task)->with('status', __('Task :reference assigned to :name.', ['reference' => $task->reference(), 'name' => $request->assignee()->name]));
    }

    public function show(Request $request, Task $task): View
    {
        Gate::authorize('view', $task);

        return $this->taskPage($task, $request->user());
    }

    public function edit(Request $request, Task $task): View
    {
        Gate::authorize('update', $task);

        $task->load('assignees');

        return view('admin.tasks.edit', [
            'task' => $task,
            ...$this->formOptions($request->user(), $task),
        ]);
    }

    public function update(UpdateTaskRequest $request, Task $task, TaskWorkflow $workflow): RedirectResponse
    {
        $workflow->update($task, $request->taskDetails(), $request->assignee(), $request->project(), $request->user());

        return to_route('admin.tasks.show', $task)->with('status', __('Task saved.'));
    }

    /**
     * Soft delete the task; its history stays in the audit log.
     */
    public function destroy(DestroyTaskRequest $request, Task $task, ActivityLogger $logger): RedirectResponse
    {
        $task->delete();

        $logger->log(AuditEvent::TaskDeleted, "Deleted task {$task->reference()} “{$task->title}”", $task);

        return to_route('admin.tasks.index')->with('status', __('Task :reference was deleted.', ['reference' => $task->reference()]));
    }

    /**
     * Projects and employees the user may pick, plus the task's current ones
     * when editing.
     *
     * @return array<string, mixed>
     */
    private function formOptions(User $user, ?Task $task = null): array
    {
        $currentAssigneeIds = $task?->assignees->pluck('id')->all() ?? [];

        return [
            'priorities' => TaskPriority::options(),
            'projects' => Project::query()
                ->where(fn (Builder $query) => $query->visibleTo($user))
                ->when($task?->project_id, fn (Builder $query, int $projectId) => $query->orWhereKey($projectId))
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
            'employees' => User::query()
                ->where(fn (Builder $query) => $query->manageableBy($user)->active())
                ->orWhereIn('id', $currentAssigneeIds)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
        ];
    }
}
