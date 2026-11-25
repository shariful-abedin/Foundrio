<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\Department;
use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The only place employee accounts are created, edited, activated and
 * deactivated, for both the admin pages and the API. Every change is
 * written to the audit log.
 *
 * Callers authorize the actor and validate the input first.
 */
class EmployeeAccounts
{
    public function __construct(private ActivityLogger $logger) {}

    /**
     * Create an active employee with a temporary password they must replace
     * at first sign-in. An administrator becomes the employee's manager; a
     * super administrator chooses one.
     *
     * @param  array{name: string, email: string, password: string}  $account
     * @param  array<string, mixed>  $profile
     */
    public function create(User $actor, array $account, array $profile, ?int $managerId): User
    {
        $employee = DB::transaction(function () use ($actor, $account, $profile, $managerId): User {
            $employee = new User($account);
            $employee->role = UserRole::Employee;
            $employee->is_active = true;
            $employee->password_changed_at = null;
            $employee->save();

            $employeeProfile = new EmployeeProfile($profile);
            $employeeProfile->employee_code = EmployeeProfile::codeFor($employee);
            $employeeProfile->managed_by = $actor->isSuperAdmin() ? $managerId : $actor->id;
            $employee->employeeProfile()->save($employeeProfile);

            return $employee;
        });

        $this->logger->log(AuditEvent::EmployeeCreated, "Created employee account for {$employee->name}", $employee, ['email' => $employee->email], $actor);

        return $employee;
    }

    /**
     * Edit the account and staff profile. The password is never changed
     * here, and only a super administrator moves the employee to another
     * manager.
     *
     * @param  array{name: string, email: string}  $account
     * @param  array<string, mixed>  $profile
     */
    public function update(User $actor, User $employee, array $account, array $profile, ?int $managerId): void
    {
        DB::transaction(function () use ($actor, $employee, $account, $profile, $managerId): void {
            $employee->fill($account)->save();

            $employeeProfile = $employee->employeeProfile()->firstOrNew();
            $employeeProfile->fill($profile);
            $employeeProfile->employee_code ??= EmployeeProfile::codeFor($employee);

            if ($actor->isSuperAdmin()) {
                $employeeProfile->managed_by = $managerId;
            }

            $employeeProfile->save();
        });

        $this->logger->log(AuditEvent::EmployeeUpdated, "Updated employee account of {$employee->name}", $employee, actor: $actor);
    }

    /**
     * Move the employee to another managing administrator (or none) and,
     * optionally, another department. Used by the Super Admin panel, where
     * it can override an administrator's arrangement. Returns the changes.
     *
     * @return array<string, array{from: string|null, to: string|null}>
     */
    public function transfer(User $actor, User $employee, ?User $manager, ?Department $department, string $reason): array
    {
        // An employee without a staff profile gets one; the department is
        // then required by the request (TransferEmployeeRequest).
        $employeeProfile = $employee->employeeProfile()->with('manager')->firstOrNew();
        $employeeProfile->employee_code ??= EmployeeProfile::codeFor($employee);
        $employeeProfile->designation ??= 'Employee';

        $changes = [];

        if ($employeeProfile->managed_by !== $manager?->id) {
            $changes['manager'] = ['from' => $employeeProfile->manager?->name, 'to' => $manager?->name];
            $employeeProfile->managed_by = $manager?->id;
        }

        if ($department !== null && $employeeProfile->department !== $department) {
            $changes['department'] = ['from' => $employeeProfile->department?->label(), 'to' => $department->label()];
            $employeeProfile->department = $department;
        }

        if ($changes === []) {
            return [];
        }

        $employeeProfile->save();

        $this->logger->log(AuditEvent::EmployeeTransferred, "Transferred employee {$employee->name}", $employee, [
            'changes' => $changes,
            'reason' => $reason,
        ], $actor);

        return $changes;
    }

    /**
     * Remove (soft delete) the account: the employee can no longer sign in,
     * and their tasks and history stay on record.
     */
    public function delete(User $actor, User $employee): void
    {
        $employee->delete();

        $this->logger->log(AuditEvent::EmployeeDeleted, "Deleted employee account of {$employee->name}", $employee, ['email' => $employee->email], $actor);
    }

    /**
     * Activate or deactivate the account; nothing is deleted. A deactivated
     * employee is signed out on their next request (EnsureAccountIsActive)
     * and cannot sign in again until reactivated. Returns whether the status
     * changed.
     */
    public function setActive(User $actor, User $employee, bool $isActive): bool
    {
        if ($employee->is_active === $isActive) {
            return false;
        }

        $employee->is_active = $isActive;
        $employee->save();

        $this->logger->log(
            $isActive ? AuditEvent::EmployeeActivated : AuditEvent::EmployeeDeactivated,
            ($isActive ? 'Activated' : 'Deactivated')." employee account of {$employee->name}",
            $employee,
            actor: $actor,
        );

        return true;
    }
}
