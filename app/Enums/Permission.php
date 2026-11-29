<?php

namespace App\Enums;

/**
 * Actions the Super Admin can grant or revoke per role (Role & Permission
 * Management). Every permission is granted by default, so the application
 * behaves exactly as before until a Super Admin revokes one; overrides are
 * stored in `role_permissions` and read by App\Services\PermissionRegistry.
 *
 * Permissions narrow what a role may do; they never widen it. The policies
 * keep every existing scope rule (for example an administrator only edits
 * the employees they manage) and additionally require the permission.
 * Super administrators are never restricted.
 *
 * Values are stored in the database, so existing values must never change.
 */
enum Permission: string
{
    case EmployeesCreate = 'employees.create';
    case EmployeesUpdate = 'employees.update';
    case DesignationsManage = 'designations.manage';
    case ProjectsCreate = 'projects.create';
    case ProjectsUpdate = 'projects.update';
    case TasksCreate = 'tasks.create';
    case TasksUpdate = 'tasks.update';
    case TasksDelete = 'tasks.delete';
    case InquiriesManage = 'inquiries.manage';
    case ReportsView = 'reports.view';

    case TasksChangeStatus = 'tasks.change_status';
    case TasksComment = 'tasks.comment';
    case TasksPostUpdates = 'tasks.post_updates';

    public function label(): string
    {
        return match ($this) {
            self::EmployeesCreate => 'Add employees',
            self::EmployeesUpdate => 'Edit and (de)activate employees',
            self::DesignationsManage => 'Manage designations',
            self::ProjectsCreate => 'Create projects',
            self::ProjectsUpdate => 'Edit projects and post progress notes',
            self::TasksCreate => 'Create and assign tasks',
            self::TasksUpdate => 'Edit and reassign tasks',
            self::TasksDelete => 'Delete tasks',
            self::InquiriesManage => 'Update and delete project inquiries',
            self::ReportsView => 'View reports',
            self::TasksChangeStatus => 'Change the status of their tasks',
            self::TasksComment => 'Comment on their tasks',
            self::TasksPostUpdates => 'Post work updates and upload files',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::EmployeesCreate => 'Create employee accounts, who are then managed by the administrator.',
            self::EmployeesUpdate => 'Change the details of managed employees and activate or deactivate their accounts.',
            self::DesignationsManage => 'Add, rename and delete the job titles offered when adding or editing an employee.',
            self::ProjectsCreate => 'Start new company projects.',
            self::ProjectsUpdate => 'Edit the projects they are responsible for, change the team and post progress notes.',
            self::TasksCreate => 'Create tasks and assign them to managed employees.',
            self::TasksUpdate => 'Edit tasks, change deadlines and reassign them.',
            self::TasksDelete => 'Remove tasks from every list.',
            self::InquiriesManage => 'Change the status of “Start a project” inquiries and delete them.',
            self::ReportsView => 'Open the performance and project reports.',
            self::TasksChangeStatus => 'Move assigned tasks to another status, e.g. submit them for review.',
            self::TasksComment => 'Add comments to assigned tasks.',
            self::TasksPostUpdates => 'Post work updates with file attachments on assigned tasks.',
        };
    }

    /**
     * The area of the application the permission belongs to.
     */
    public function group(): string
    {
        return match ($this) {
            self::EmployeesCreate, self::EmployeesUpdate, self::DesignationsManage => 'People',
            self::ProjectsCreate, self::ProjectsUpdate => 'Projects',
            self::TasksCreate, self::TasksUpdate, self::TasksDelete,
            self::TasksChangeStatus, self::TasksComment, self::TasksPostUpdates => 'Tasks',
            self::InquiriesManage => 'Inquiries',
            self::ReportsView => 'Reports',
        };
    }

    /**
     * The role the permission applies to. Administrators manage work;
     * employees carry it out.
     */
    public function role(): UserRole
    {
        return match ($this) {
            self::TasksChangeStatus, self::TasksComment, self::TasksPostUpdates => UserRole::Employee,
            default => UserRole::Admin,
        };
    }

    /**
     * Whether the permission is granted when no override is stored.
     */
    public function grantedByDefault(): bool
    {
        return true;
    }

    /**
     * Roles whose permissions the Super Admin manages.
     *
     * @return list<UserRole>
     */
    public static function manageableRoles(): array
    {
        return [UserRole::Admin, UserRole::Employee];
    }

    /**
     * @return list<self>
     */
    public static function forRole(UserRole $role): array
    {
        return array_values(array_filter(self::cases(), fn (self $permission): bool => $permission->role() === $role));
    }
}
