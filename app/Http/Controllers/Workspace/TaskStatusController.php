<?php

namespace App\Http\Controllers\Workspace;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\UpdateTaskStatusRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskWorkflow;
use Illuminate\Http\RedirectResponse;

class TaskStatusController extends Controller
{
    /**
     * Move a task to another status. The change is visible to everyone
     * involved straight away, and they are notified.
     */
    public function __invoke(UpdateTaskStatusRequest $request, Task $task, TaskWorkflow $workflow): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $status = $request->enum('status', TaskStatus::class);

        $workflow->changeStatus($task, $status, $user);

        return to_route($user->role->taskRoute(), $task)
            ->with('status', __('Task marked :status.', ['status' => $status->label()]));
    }
}
