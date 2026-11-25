<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may manage staff accounts.
 *
 * - Super administrators manage every employee and administrator account.
 * - Administrators create employees and see only the employees they manage.
 * - Nobody edits super administrator accounts from the web; they are
 *   created on the command line. In the Super Admin panel, only the original
 *   Super Admin may restrict (block or sign out) another Super Admin, and the
 *   original Super Admin account cannot be restricted at all.
 * - A Super Admin can revoke adding and editing employees from
 *   administrators (App\Enums\Permission); a revoked action is refused with
 *   403.
 *
 * An employee an administrator does not manage is reported as not found,
 * so its existence is not revealed.
 */
class UserPolicy
{
    public function viewAnyEmployees(User $user): bool
    {
        return $user->hasAdministrativeRole();
    }

    public function viewEmployee(User $user, User $employee): Response
    {
        if (! $employee->isEmployee()) {
            return Response::denyAsNotFound();
        }

        if ($user->isSuperAdmin() || ($user->isAdmin() && $this->manages($user, $employee))) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function createEmployee(User $user): bool
    {
        return $user->hasAdministrativeRole() && $user->hasPermission(Permission::EmployeesCreate);
    }

    /**
     * Edit, deactivate and reactivate: a super administrator for any
     * employee, an administrator for the employees they manage.
     */
    public function updateEmployee(User $user, User $employee): Response
    {
        $view = $this->viewEmployee($user, $employee);

        if ($view->denied()) {
            return $view;
        }

        return $user->hasPermission(Permission::EmployeesUpdate)
            ? Response::allow()
            : Response::deny(__('Editing employees has been switched off for your role.'));
    }

    /**
     * Move an employee to another administrator or department (Super Admin
     * panel).
     */
    public function transferEmployee(User $user, User $employee): bool
    {
        return $user->isSuperAdmin() && $employee->isEmployee();
    }

    public function deleteEmployee(User $user, User $employee): bool
    {
        return $user->isSuperAdmin() && $employee->isEmployee();
    }

    public function viewAnyAdministrators(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function viewAdministrator(User $user, User $administrator): bool
    {
        return $user->isSuperAdmin() && $administrator->isAdmin();
    }

    public function createAdministrator(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function updateAdministrator(User $user, User $administrator): bool
    {
        return $user->isSuperAdmin() && $administrator->isAdmin();
    }

    public function resetAdministratorPassword(User $user, User $administrator): bool
    {
        return $user->isSuperAdmin() && $administrator->isAdmin();
    }

    public function deleteAdministrator(User $user, User $administrator): bool
    {
        return $user->isSuperAdmin() && $administrator->isAdmin();
    }

    /**
     * Block, unblock or sign out (force logout) a staff account from the
     * Super Admin panel.
     */
    public function manageAccountSecurity(User $user, User $account): Response
    {
        if (! $user->isSuperAdmin() || ! $account->isStaff()) {
            return Response::denyAsNotFound();
        }

        if ($user->is($account)) {
            return Response::deny(__('You cannot apply this to your own account.'));
        }

        if ($account->isOriginalSuperAdmin()) {
            return Response::deny(__('The original Super Admin account is protected.'));
        }

        if ($account->isSuperAdmin() && ! $user->isOriginalSuperAdmin()) {
            return Response::deny(__('Only the original Super Admin can restrict another Super Admin account.'));
        }

        return Response::allow();
    }

    private function manages(User $administrator, User $employee): bool
    {
        if ($employee->relationLoaded('employeeProfile')) {
            return $employee->employeeProfile?->managed_by === $administrator->id;
        }

        return EmployeeProfile::query()
            ->where('user_id', $employee->id)
            ->where('managed_by', $administrator->id)
            ->exists();
    }
}
