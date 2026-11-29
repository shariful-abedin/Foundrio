<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\Department;
use App\Models\Designation;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adds, changes and removes designations, keeping the employees who hold a
 * title in step and recording every change in the audit log.
 */
class DesignationCatalog
{
    public function __construct(private ActivityLogger $logger) {}

    public function create(User $actor, string $name, Department $department): Designation
    {
        $designation = Designation::create(['name' => $name, 'department' => $department]);

        $this->logger->log(AuditEvent::DesignationCreated, "Added the designation {$designation->name}", $designation, ['department' => $department->label()], actor: $actor);

        return $designation;
    }

    /**
     * Rename the designation or move it to another department. Employees who
     * hold the old name are given the new one in the same transaction.
     *
     * @return int how many employees were given the new name
     */
    public function update(User $actor, Designation $designation, string $name, Department $department): int
    {
        $oldName = $designation->name;
        $oldDepartment = $designation->department;

        return DB::transaction(function () use ($actor, $designation, $name, $department, $oldName, $oldDepartment): int {
            $designation->fill(['name' => $name, 'department' => $department])->save();

            $renamedEmployees = $oldName === $name
                ? 0
                : EmployeeProfile::query()->where('designation', $oldName)->update(['designation' => $name]);

            $changes = array_filter([
                'name' => $oldName !== $name ? ['from' => $oldName, 'to' => $name] : null,
                'department' => $oldDepartment !== $department ? ['from' => $oldDepartment->label(), 'to' => $department->label()] : null,
                'employees_renamed' => $renamedEmployees > 0 ? $renamedEmployees : null,
            ]);

            $this->logger->log(AuditEvent::DesignationUpdated, "Updated the designation {$name}", $designation, $changes, actor: $actor);

            return $renamedEmployees;
        });
    }

    /**
     * Remove the designation. DestroyDesignationRequest has already checked
     * that no employee holds it.
     */
    public function delete(User $actor, Designation $designation): void
    {
        $designation->delete();

        $this->logger->log(AuditEvent::DesignationDeleted, "Deleted the designation {$designation->name}", $designation, ['department' => $designation->department->label()], actor: $actor);
    }
}
