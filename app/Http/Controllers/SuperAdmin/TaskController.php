<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Services\CompanyMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    /**
     * Every task in the company, open work and nearest deadlines first.
     * Tasks are worked on in the admin workspace, which each row links to.
     */
    public function __invoke(Request $request, CompanyMetrics $metrics): View
    {
        Gate::authorize('access-super-admin-panel');

        /** @var array{search?: string, status?: string, priority?: string, project?: string, state?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'status' => [Rule::enum(TaskStatus::class)],
            'priority' => [Rule::enum(TaskPriority::class)],
            'project' => ['integer'],
            'state' => [Rule::in(['open', 'overdue', 'done'])],
        ])->valid();

        $search = $filters['search'] ?? '';
        $status = TaskStatus::tryFrom($filters['status'] ?? '');
        $priority = TaskPriority::tryFrom($filters['priority'] ?? '');
        $projectId = isset($filters['project']) ? (int) $filters['project'] : null;
        $state = $filters['state'] ?? null;

        $tasks = Task::query()
            ->with(['assignees', 'project', 'creator'])
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', "%{$search}%"))
            ->when($status, fn (Builder $query, TaskStatus $status) => $query->where('status', $status))
            ->when($priority, fn (Builder $query, TaskPriority $priority) => $query->where('priority', $priority))
            ->when($projectId, fn (Builder $query, int $projectId) => $query->where('project_id', $projectId))
            ->when($state === 'open', fn (Builder $query) => $query->open())
            ->when($state === 'overdue', fn (Builder $query) => $query->overdue())
            ->when($state === 'done', fn (Builder $query) => $query->done())
            ->orderByRaw('case when completed_at is null then 0 else 1 end')
            ->byUrgency()
            ->paginate(20)
            ->withQueryString();

        return view('super-admin.tasks.index', [
            'tasks' => $tasks,
            'summary' => $metrics->taskSummary(Task::query()),
            'search' => $search,
            'status' => $status,
            'priority' => $priority,
            'projectId' => $projectId,
            'state' => $state,
            'statuses' => TaskStatus::options(),
            'priorities' => TaskPriority::options(),
            'projects' => Project::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
