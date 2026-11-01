<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Super administrators manage every project. Administrators create projects
 * and manage the ones they are responsible for; other projects are reported
 * as not found. Only super administrators delete projects.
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
        return $user->hasAdministrativeRole();
    }

    /**
     * Determine whether the user can update the model, its team and its
     * progress notes.
     */
    public function update(User $user, Project $project): Response
    {
        return $this->view($user, $project);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Project $project): bool
    {
        return $user->isSuperAdmin();
    }

    private function manages(User $user, Project $project): bool
    {
        return $user->isSuperAdmin() || ($user->isAdmin() && $project->isManagedBy($user));
    }
}
