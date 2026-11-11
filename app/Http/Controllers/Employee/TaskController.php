<?php

namespace App\Http\Controllers\Employee;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Concerns\RendersTaskPage;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    use RendersTaskPage;

    /**
     * The employee's own tasks, including finished ones (their task
     * history). Open work comes first, nearest deadline first.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Task::class);

        /** @var User $user */
        $user = $request->user();

        /** @var array{search?: string, status?: string, priority?: string, project?: string, overdue?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'status' => [Rule::enum(TaskStatus::class)],
            'priority' => [Rule::enum(TaskPriority::class)],
            'project' => ['integer'],
            'overdue' => ['boolean'],
        ])->valid();

        $search = $filters['search'] ?? '';
        $status = TaskStatus::tryFrom($filters['status'] ?? '');
        $priority = TaskPriority::tryFrom($filters['priority'] ?? '');
        $projectId = isset($filters['project']) ? (int) $filters['project'] : null;
        $onlyOverdue = (bool) ($filters['overdue'] ?? false);

        $tasks = Task::query()
            ->assignedTo($user)
            // Only the employee's own assignment row: when and by whom they were assigned.
            ->with(['project', 'assignees' => fn (BelongsToMany $assignees) => $assignees->whereKey($user->id)])
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', "%{$search}%"))
            ->when($status, fn (Builder $query, TaskStatus $status) => $query->where('status', $status))
            ->when($priority, fn (Builder $query, TaskPriority $priority) => $query->where('priority', $priority))
            ->when($projectId, fn (Builder $query, int $projectId) => $query->where('project_id', $projectId))
            ->when($onlyOverdue, fn (Builder $query) => $query->overdue())
            ->orderByRaw('case when completed_at is null then 0 else 1 end')
            ->byUrgency()
            ->paginate(15)
            ->withQueryString();

        $assignerIds = $tasks->getCollection()
            ->map(fn (Task $task): ?int => $task->assignees->first()?->pivot->assigned_by)
            ->filter()
            ->unique();

        return view('employee.tasks.index', [
            'tasks' => $tasks,
            'assignerNames' => User::withTrashed()->whereKey($assignerIds)->pluck('name', 'id')->all(),
            'search' => $search,
            'status' => $status,
            'priority' => $priority,
            'projectId' => $projectId,
            'onlyOverdue' => $onlyOverdue,
            'statuses' => TaskStatus::options(),
            'priorities' => TaskPriority::options(),
            'projects' => Project::query()->involving($user)->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    /**
     * One of the employee's tasks. Another employee's task is reported as
     * not found.
     */
    public function show(Request $request, Task $task): View
    {
        Gate::authorize('view', $task);

        return $this->taskPage($task, $request->user());
    }
}
