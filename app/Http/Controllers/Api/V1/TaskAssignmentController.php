<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTaskAssignmentRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Who a task is assigned to, and when it is due. Validation and
 * authorization are those of editing a task (App\Http\Requests\Admin and
 * App\Policies\TaskPolicy), so a task another administrator manages is a 404.
 */
class TaskAssignmentController extends Controller
{
    /**
     * Assign the task to exactly the employees given, one or more, and set
     * its deadline. Employees left out are removed from the task.
     */
    public function update(UpdateTaskAssignmentRequest $request, Task $task, TaskWorkflow $workflow): TaskResource
    {
        $workflow->assign($task, $request->assignees(), $request->deadline(), $request->user());

        return new TaskResource($task->load(['assignees', 'project', 'creator']));
    }

    /**
     * Take one employee off the task. The last assigned employee cannot be
     * removed (422); an employee not on the task is a 404.
     */
    public function destroy(Request $request, Task $task, User $employee, TaskWorkflow $workflow): TaskResource
    {
        Gate::authorize('update', $task);

        abort_unless($task->isAssignedTo($employee), Response::HTTP_NOT_FOUND);

        $workflow->unassign($task, $employee, $request->user());

        return new TaskResource($task->load(['assignees', 'project', 'creator']));
    }
}
