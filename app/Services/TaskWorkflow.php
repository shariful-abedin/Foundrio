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
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * The only place a task's status, assigned employees, deadline, responsible
 * administrator, project and workflow timestamps change. Every change is written to the audit log and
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
     * Create a task assigned to one or more employees, each of whom is
     * notified.
     *
     * @param  array{title: string, description: string, priority: string, start_date: ?string, deadline: \DateTimeInterface}  $details
     * @param  Collection<int, User>  $assignees
     */
    public function create(User $creator, array $details, Collection $assignees, ?Project $project): Task
    {
        [$task, $added] = DB::transaction(function () use ($creator, $details, $assignees, $project): array {
            $task = new Task($details);
            $task->status = TaskStatus::Pending;
            $task->created_by = $creator->id;
            $task->project_id = $project?->id;
            $task->save();

            [$added] = $this->syncAssignees($task, $assignees, $creator);

            return [$task, $added];
        });

        $this->logger->log(AuditEvent::TaskCreated, "Created task {$task->reference()} “{$task->title}”", $task, actor: $creator);
        $this->recordAssignmentChanges($task, $added, collect(), $creator);

        return $task;
    }

    /**
     * @param  array{title: string, description: string, priority: string, start_date: ?string, deadline: \DateTimeInterface}  $details
     * @param  Collection<int, User>  $assignees
     */
    public function update(Task $task, array $details, Collection $assignees, ?Project $project, User $actor): Task
    {
        [$added, $removed] = DB::transaction(function () use ($task, $details, $assignees, $project, $actor): array {
            $task->fill($details);
            $task->project_id = $project?->id;
            $task->save();

            return $this->syncAssignees($task, $assignees, $actor);
        });

        $this->logger->log(AuditEvent::TaskUpdated, "Updated task {$task->reference()} “{$task->title}”", $task, actor: $actor);
        $this->recordAssignmentChanges($task, $added, $removed, $actor);

        return $task;
    }

    /**
     * Replace who the task is assigned to and when it is due, leaving the
     * rest of the task as it is.
     *
     * @param  Collection<int, User>  $assignees
     */
    public function assign(Task $task, Collection $assignees, CarbonInterface $deadline, User $actor): Task
    {
        $previousDeadline = $task->deadline;

        [$added, $removed] = DB::transaction(function () use ($task, $assignees, $deadline, $actor): array {
            $task->deadline = $deadline;
            $task->save();

            return $this->syncAssignees($task, $assignees, $actor);
        });

        if (! $previousDeadline->equalTo($task->deadline)) {
            $this->logger->log(AuditEvent::TaskUpdated, "Moved the deadline of task {$task->reference()} to {$task->deadline->format('j M Y')}", $task, [
                'previous_deadline' => $previousDeadline->toIso8601String(),
            ], $actor);
        }

        $this->recordAssignmentChanges($task, $added, $removed, $actor);

        return $task;
    }

    /**
     * Take one employee off the task. A task always keeps at least one
     * assigned employee.
     *
     * @throws ValidationException when the employee is the only one assigned
     */
    public function unassign(Task $task, User $employee, User $actor): void
    {
        DB::transaction(function () use ($task, $employee): void {
            // Lock the task so two removals at once cannot leave it with nobody.
            Task::query()->whereKey($task->id)->lockForUpdate()->first();

            if ($task->assignees()->count() <= 1) {
                throw ValidationException::withMessages([
                    'employee' => __('A task needs at least one assigned employee. Assign someone else first.'),
                ]);
            }

            $task->assignees()->detach($employee->id);
            $task->unsetRelation('assignees');
        });

        $this->recordAssignmentChanges($task, collect(), collect([$employee]), $actor);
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
    /**
     * Assign exactly the given employees: those already on the task keep
     * their original assignment, the rest are added, anyone else is removed.
     * Runs inside the caller's transaction; the unique (task, employee) key
     * keeps an employee from being assigned twice.
     *
     * @param  Collection<int, User>  $assignees
     * @return array{0: Collection<int, User>, 1: Collection<int, User>} the employees added and removed
     */
    private function syncAssignees(Task $task, Collection $assignees, User $actor): array
    {
        $current = $task->assignees()->get();
        $added = $assignees->reject(fn (User $assignee): bool => $current->contains('id', $assignee->id))->values();
        $removed = $current->reject(fn (User $assignee): bool => $assignees->contains('id', $assignee->id))->values();

        if ($added->contains(fn (User $assignee): bool => ! $assignee->isEmployee() || ! $assignee->is_active)) {
            throw new InvalidArgumentException('Only active employees can be assigned a task.');
        }

        if ($removed->isNotEmpty()) {
            $task->assignees()->detach($removed->pluck('id')->all());
        }

        if ($added->isNotEmpty()) {
            $task->assignees()->attach($added->mapWithKeys(fn (User $assignee): array => [$assignee->id => ['assigned_by' => $actor->id]])->all());
        }

        $task->unsetRelation('assignees');

        return [$added, $removed];
    }

    /**
     * Audit who was added and removed, and notify the employees just added.
     *
     * @param  Collection<int, User>  $added
     * @param  Collection<int, User>  $removed
     */
    private function recordAssignmentChanges(Task $task, Collection $added, Collection $removed, User $actor): void
    {
        if ($added->isNotEmpty()) {
            $this->logger->log(AuditEvent::TaskAssigned, "Assigned task {$task->reference()} to {$added->pluck('name')->join(', ', ' and ')}", $task, [
                'assignee_ids' => $added->pluck('id')->all(),
            ], $actor);

            Notification::send($added, new TaskAssigned($task, $actor));
        }

        if ($removed->isNotEmpty()) {
            $this->logger->log(AuditEvent::TaskUnassigned, "Removed {$removed->pluck('name')->join(', ', ' and ')} from task {$task->reference()}", $task, [
                'assignee_ids' => $removed->pluck('id')->all(),
            ], $actor);
        }
    }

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
