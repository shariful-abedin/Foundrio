<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\AuditEvent;
use App\Http\Requests\Workspace\StoreTaskUpdateRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * The task page is shared by the admin panel and the employee area; what a
 * viewer may do on it is decided by App\Policies\TaskPolicy.
 */
trait RendersTaskPage
{
    protected function taskPage(Task $task, User $viewer): View
    {
        $task->load([
            'project',
            'creator',
            'approver',
            'assignees.employeeProfile',
            'briefAttachments.uploader',
            'submissions' => fn ($submissions) => $submissions->with(['submitter', 'attachments'])->latest()->latest('id'),
            'comments' => fn ($comments) => $comments->with('author')->oldest()->oldest('id'),
            'activities' => fn ($activities) => $activities->with('user')
                ->whereIn('event', [AuditEvent::TaskCreated, AuditEvent::TaskAssigned, AuditEvent::TaskUnassigned, AuditEvent::TaskUpdated, AuditEvent::TaskStatusChanged])
                ->latest('id')
                ->limit(25),
        ]);

        // Status changes can be switched off for a role (Role & Permission
        // Management); the policy's message then explains why.
        $statusDecision = Gate::forUser($viewer)->inspect('changeStatus', $task);

        return view('workspace.tasks.show', [
            'task' => $task,
            'viewer' => $viewer,
            'statusOptions' => $statusDecision->allowed()
                ? collect($task->status->allowedTransitionsFor($viewer->role))
                    ->mapWithKeys(fn ($status): array => [$status->value => $status->label()])
                    ->all()
                : [],
            'statusLockedMessage' => $statusDecision->allowed() ? null : $statusDecision->message(),
            'allowedExtensions' => StoreTaskUpdateRequest::ALLOWED_EXTENSIONS,
            'maxFiles' => StoreTaskUpdateRequest::MAX_FILES,
        ]);
    }
}
