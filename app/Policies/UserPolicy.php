<?php

namespace App\Policies;

use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may manage staff accounts.
 *
 * - Super administrators manage every employee and administrator account.
 * - Administrators create employees and see only the employees they manage.
 * - Nobody manages super administrator accounts from the web; they are
 *   created on the command line.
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
        return $user->hasAdministrativeRole();
    }

    /**
     * Edit, deactivate and reactivate: a super administrator for any
     * employee, an administrator for the employees they manage.
     */
    public function updateEmployee(User $user, User $employee): Response
    {
        return $this->viewEmployee($user, $employee);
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
