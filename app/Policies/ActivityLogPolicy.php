<?php

namespace App\Policies;

use App\Models\User;

/**
 * The company-wide audit log, including every administrator's activity, is
 * for super administrators only.
 */
class ActivityLogPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
