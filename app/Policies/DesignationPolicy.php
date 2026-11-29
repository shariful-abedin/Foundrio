<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Designation;
use App\Models\User;

/**
 * Administrators and super administrators manage the designation list. A
 * Super Admin can revoke it from administrators ("Manage designations" in
 * Roles & permissions); super administrators are never restricted. Whether
 * a designation is still held by employees is checked when deleting, with a
 * message, rather than here.
 */
class DesignationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $this->manages($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Designation $designation): bool
    {
        return $this->manages($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Designation $designation): bool
    {
        return $this->manages($user);
    }

    private function manages(User $user): bool
    {
        return $user->hasAdministrativeRole() && $user->hasPermission(Permission::DesignationsManage);
    }
}
