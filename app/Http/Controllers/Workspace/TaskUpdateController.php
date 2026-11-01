<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\StoreTaskUpdateRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskWorkflow;
use Illuminate\Http\RedirectResponse;

class TaskUpdateController extends Controller
{
    /**
     * Post a work update, with a progress note, files or both.
     */
    public function __invoke(StoreTaskUpdateRequest $request, Task $task, TaskWorkflow $workflow): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $notes = $request->string('notes')->trim()->toString();

        $workflow->postUpdate($task, $user, $notes === '' ? null : $notes, $request->uploads());

        return redirect()->to(route($user->role->taskRoute(), $task).'#updates')->with('status', __('Work update posted.'));
    }
}
