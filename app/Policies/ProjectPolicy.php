<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Super administrators manage every project. Administrators create projects
 * and manage the ones they are responsible for; other projects are reported
 * as not found. Only super administrators delete projects and use project
 * oversight (approve, reassign, override and close).
 *
 * A Super Admin can revoke creating or editing projects from administrators
 * (App\Enums\Permission); a revoked action is refused with 403.
 */
class ProjectPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAdministrativeRole();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Project $project): Response
    {
        return $this->manages($user, $project) ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAdministrativeRole() && $user->hasPermission(Permission::ProjectsCreate);
    }

    /**
     * Determine whether the user can update the model, its team and its
     * progress notes.
     */
    public function update(User $user, Project $project): Response
    {
        $view = $this->view($user, $project);

        if ($view->denied()) {
            return $view;
        }

        return $user->hasPermission(Permission::ProjectsUpdate)
            ? Response::allow()
            : Response::deny(__('Editing projects has been switched off for your role.'));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Project $project): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Project oversight in the Super Admin panel: approve, reassign,
     * override and close.
     */
    public function oversee(User $user, Project $project): bool
    {
        return $user->isSuperAdmin();
    }

    private function manages(User $user, Project $project): bool
    {
        return $user->isSuperAdmin() || ($user->isAdmin() && $project->isManagedBy($user));
    }
}
