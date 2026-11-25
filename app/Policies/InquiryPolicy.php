<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Inquiry;
use App\Models\User;

/**
 * Inquiries hold clients' personal details, so only administrators and super
 * administrators may see or manage them. Visitors create inquiries through
 * the public form, which needs no account. A Super Admin can revoke managing
 * (updating and deleting) inquiries from administrators.
 */
class InquiryPolicy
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
    public function view(User $user, Inquiry $inquiry): bool
    {
        return $user->hasAdministrativeRole();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Inquiry $inquiry): bool
    {
        return $user->hasAdministrativeRole() && $user->hasPermission(Permission::InquiriesManage);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Inquiry $inquiry): bool
    {
        return $user->hasAdministrativeRole() && $user->hasPermission(Permission::InquiriesManage);
    }
}
