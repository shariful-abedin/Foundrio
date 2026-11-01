<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Super administrators see every task, administrators the tasks they are
 * responsible for (see Task::managedBy()), and employees only the tasks
 * assigned to them. A task outside the user's reach is reported as not
 * found, so other people's work is not revealed.
 */
class TaskPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    /**
     * Determine whether the user can view the model, comment on it and post
     * work updates with files.
     */
    public function view(User $user, Task $task): Response
    {
        return $this->canSee($user, $task) ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAdministrativeRole();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Task $task): Response
    {
        return $user->hasAdministrativeRole() && $this->canSee($user, $task)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Task $task): Response
    {
        return $this->update($user, $task);
    }

    /**
     * Determine whether the user can move the task to another status.
     */
    public function changeStatus(User $user, Task $task): Response
    {
        if (! $this->canSee($user, $task)) {
            return Response::denyAsNotFound();
        }

        return $task->status->allowedTransitionsFor($user->role) === []
            ? Response::deny(__('This task has been approved and can no longer be changed.'))
            : Response::allow();
    }

    private function canSee(User $user, Task $task): bool
    {
        return match (true) {
            $user->isSuperAdmin() => true,
            $user->isAdmin() => $task->isManagedBy($user),
            $user->isEmployee() => $task->isAssignedTo($user),
            default => false,
        };
    }
}
