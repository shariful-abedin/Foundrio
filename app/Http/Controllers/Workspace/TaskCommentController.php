<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\StoreTaskCommentRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskWorkflow;
use Illuminate\Http\RedirectResponse;

class TaskCommentController extends Controller
{
    /**
     * Add a comment to a task's discussion.
     */
    public function __invoke(StoreTaskCommentRequest $request, Task $task, TaskWorkflow $workflow): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $workflow->comment($task, $user, $request->string('body')->trim()->toString());

        return redirect()->to(route($user->role->taskRoute(), $task).'#comments')->with('status', __('Comment posted.'));
    }
}
