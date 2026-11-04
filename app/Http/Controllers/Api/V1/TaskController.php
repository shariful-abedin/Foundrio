<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTaskRequest;
use App\Http\Requests\Admin\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Tasks over JSON. Validation, authorization and the task rules are the
 * admin pages' own (App\Http\Requests\Admin, App\Policies\TaskPolicy and
 * App\Services\TaskWorkflow), so a task another administrator manages is a
 * 404 here too.
 */
class TaskController extends Controller
{
    /**
     * Create a task. Responds 201.
     */
    public function store(StoreTaskRequest $request, TaskWorkflow $workflow): TaskResource
    {
        $task = $workflow->create($request->user(), $request->taskDetails(), $request->assignees(), $request->project());

        return new TaskResource($task->load(['assignees', 'project', 'creator']));
    }

    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);

        return new TaskResource($task->load(['assignees', 'project', 'creator']));
    }

    public function update(UpdateTaskRequest $request, Task $task, TaskWorkflow $workflow): TaskResource
    {
        $workflow->update($task, $request->taskDetails(), $request->assignees(), $request->project(), $request->user());

        return new TaskResource($task->load(['assignees', 'project', 'creator']));
    }

    /**
     * Soft delete the task; its history stays in the audit log. Responds 204.
     */
    public function destroy(Request $request, Task $task, TaskWorkflow $workflow): Response
    {
        Gate::authorize('delete', $task);

        $workflow->delete($task, $request->user());

        return response()->noContent();
    }
}
