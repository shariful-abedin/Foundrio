<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Super administrators see every task, administrators the tasks they are
 * responsible for (see Task::managedBy()), and employees only the tasks
 * assigned to them. A task outside the user's reach is reported as not
 * found, so other people's work is not revealed.
 *
 * Within that reach, a Super Admin can revoke individual actions from the
 * administrator or employee role (App\Enums\Permission); a revoked action is
 * refused with 403.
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
     * Determine whether the user can comment on the task.
     */
    public function comment(User $user, Task $task): Response
    {
        return $this->withinReach($user, $task, $user->isEmployee() ? Permission::TasksComment : null);
    }

    /**
     * Determine whether the user can post a work update with files.
     */
    public function postUpdate(User $user, Task $task): Response
    {
        return $this->withinReach($user, $task, $user->isEmployee() ? Permission::TasksPostUpdates : null);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAdministrativeRole() && $user->hasPermission(Permission::TasksCreate);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Task $task): Response
    {
        if (! $user->hasAdministrativeRole() || ! $this->canSee($user, $task)) {
            return Response::denyAsNotFound();
        }

        return $this->permitted($user, Permission::TasksUpdate);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Task $task): Response
    {
        if (! $user->hasAdministrativeRole() || ! $this->canSee($user, $task)) {
            return Response::denyAsNotFound();
        }

        return $this->permitted($user, Permission::TasksDelete);
    }

    /**
     * Determine whether the user can move the task to another status.
     */
    public function changeStatus(User $user, Task $task): Response
    {
        if (! $this->canSee($user, $task)) {
            return Response::denyAsNotFound();
        }

        if ($user->isEmployee() && ! $user->hasPermission(Permission::TasksChangeStatus)) {
            return Response::deny(__('Changing the status of tasks has been switched off for your role.'));
        }

        return $task->status->allowedTransitionsFor($user->role) === []
            ? Response::deny(__('This task has been approved and can no longer be changed.'))
            : Response::allow();
    }

    private function withinReach(User $user, Task $task, ?Permission $permission): Response
    {
        if (! $this->canSee($user, $task)) {
            return Response::denyAsNotFound();
        }

        return $permission === null ? Response::allow() : $this->permitted($user, $permission);
    }

    private function permitted(User $user, Permission $permission): Response
    {
        return $user->hasPermission($permission)
            ? Response::allow()
            : Response::deny(__('This action has been switched off for your role.'));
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
