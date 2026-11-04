<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Notifications\TaskActivityPosted;
use App\Notifications\TaskAssigned;
use App\Notifications\TaskStatusChanged;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Throwable;

/**
 * The only place a task's status, responsible administrator, project and
 * workflow timestamps change. Every change is written to the audit log and
 * the other people involved in the task are notified.
 *
 * Callers authorize the actor first; this class enforces the status
 * transition rules of App\Enums\TaskStatus.
 */
class TaskWorkflow
{
    public function __construct(
        private ActivityLogger $logger,
        private TaskFileStorage $files,
    ) {}

    /**
     * @param  array{title: string, description: string, priority: string, start_date: ?string, deadline: \DateTimeInterface}  $details
     */
    public function create(User $creator, array $details, User $assignee, ?Project $project): Task
    {
        $task = DB::transaction(function () use ($creator, $details, $assignee, $project): Task {
            $task = new Task($details);
            $task->status = TaskStatus::Pending;
            $task->created_by = $creator->id;
            $task->project_id = $project?->id;
            $task->save();

            $task->assignees()->attach($assignee->id, ['assigned_by' => $creator->id]);

            return $task;
        });

        $this->logger->log(AuditEvent::TaskCreated, "Created task {$task->reference()} “{$task->title}”", $task, actor: $creator);
        $this->logger->log(AuditEvent::TaskAssigned, "Assigned task {$task->reference()} to {$assignee->name}", $task, ['assignee_id' => $assignee->id], $creator);

        $assignee->notify(new TaskAssigned($task, $creator));

        return $task;
    }

    /**
     * @param  array{title: string, description: string, priority: string, start_date: ?string, deadline: \DateTimeInterface}  $details
     */
    public function update(Task $task, array $details, User $assignee, ?Project $project, User $actor): Task
    {
        $previousAssignees = $task->assignees()->get();

        DB::transaction(function () use ($task, $details, $assignee, $project, $actor): void {
            $task->fill($details);
            $task->project_id = $project?->id;
            $task->save();

            $task->assignees()->sync([$assignee->id => ['assigned_by' => $actor->id]]);
        });

        $this->logger->log(AuditEvent::TaskUpdated, "Updated task {$task->reference()} “{$task->title}”", $task, actor: $actor);

        if (! $previousAssignees->contains('id', $assignee->id)) {
            $this->logger->log(AuditEvent::TaskAssigned, "Reassigned task {$task->reference()} to {$assignee->name}", $task, [
                'assignee_id' => $assignee->id,
                'previous_assignee_ids' => $previousAssignees->pluck('id')->all(),
            ], $actor);

            $assignee->notify(new TaskAssigned($task, $actor));
        }

        return $task;
    }

    /**
     * Soft delete the task; its history stays in the audit log.
     */
    public function delete(Task $task, User $actor): void
    {
        $task->delete();

        $this->logger->log(AuditEvent::TaskDeleted, "Deleted task {$task->reference()} “{$task->title}”", $task, actor: $actor);
    }

    public function changeStatus(Task $task, TaskStatus $status, User $actor): Task
    {
        $previous = $task->status;

        if (! $previous->canTransitionTo($status, $actor->role)) {
            throw new InvalidArgumentException("A {$actor->role->label()} cannot move a task from {$previous->label()} to {$status->label()}.");
        }

        $task->status = $status;

        if ($status === TaskStatus::InProgress && $task->started_at === null) {
            $task->started_at = now();
        }

        // Reopening a finished task clears its completion date.
        $task->completed_at = $status->isDone() ? ($task->completed_at ?? now()) : null;

        if ($status === TaskStatus::Approved) {
            $task->approved_at = now();
            $task->approved_by = $actor->id;
        } else {
            $task->approved_at = null;
            $task->approved_by = null;
        }

        $task->save();

        $this->logger->log(
            AuditEvent::TaskStatusChanged,
            "Moved task {$task->reference()} from {$previous->label()} to {$status->label()}",
            $task,
            ['from' => $previous->value, 'to' => $status->value],
            $actor,
        );

        Notification::send($this->peopleInvolved($task, except: $actor), new TaskStatusChanged($task, $actor, $previous));

        return $task;
    }

    /**
     * Records a work update with optional files. Stored files are removed
     * again if saving the update fails.
     *
     * @param  list<UploadedFile>  $uploads
     */
    public function postUpdate(Task $task, User $author, ?string $notes, array $uploads): TaskSubmission
    {
        /** @var list<TaskAttachment> $stored */
        $stored = [];

        try {
            $submission = DB::transaction(function () use ($task, $author, $notes, $uploads, &$stored): TaskSubmission {
                $submission = new TaskSubmission(['notes' => $notes]);
                $submission->task()->associate($task);
                $submission->user_id = $author->id;
                $submission->save();

                foreach ($uploads as $upload) {
                    $stored[] = $this->files->store($task, $upload, $author, $submission);
                }

                return $submission;
            });
        } catch (Throwable $exception) {
            $this->files->delete($stored);

            throw $exception;
        }

        $this->logger->log(
            AuditEvent::TaskUpdatePosted,
            "Posted a work update on task {$task->reference()}".($stored === [] ? '' : ' with '.trans_choice('{1} :count file|[2,*] :count files', count($stored))),
            $task,
            ['submission_id' => $submission->id, 'files' => count($stored)],
            $author,
        );

        Notification::send($this->peopleInvolved($task, except: $author), new TaskActivityPosted($task, $author, TaskActivityPosted::WORK_UPDATE));

        return $submission;
    }

    public function comment(Task $task, User $author, string $body): TaskComment
    {
        $comment = new TaskComment(['body' => $body]);
        $comment->task()->associate($task);
        $comment->user_id = $author->id;
        $comment->save();

        $this->logger->log(AuditEvent::TaskCommented, "Commented on task {$task->reference()}", $task, ['comment_id' => $comment->id], $author);

        Notification::send($this->peopleInvolved($task, except: $author), new TaskActivityPosted($task, $author, TaskActivityPosted::COMMENT));

        return $comment;
    }

    /**
     * The administrator responsible for the task and its assignees, apart
     * from the person acting. Deactivated accounts are left out.
     *
     * @return Collection<int, User>
     */
    private function peopleInvolved(Task $task, User $except): Collection
    {
        return User::query()
            ->active()
            ->where(fn ($query) => $query
                ->whereKey($task->created_by)
                ->orWhereHas('assignedTasks', fn ($assigned) => $assigned->whereKey($task->id)))
            ->whereKeyNot($except->id)
            ->get();
    }
}
