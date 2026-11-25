<?php

namespace App\Enums;

use LogicException;

/**
 * Application roles. The role is stored as a string, so another role can be
 * added here without changing the users table.
 *
 * Super administrators, administrators and employees are company staff and
 * sign in at /admin/login. Super administrators work in their own panel
 * (/super-admin) and may also use the admin panel. Super administrator
 * accounts can only be created from the command line
 * (`php artisan user:create --role=super_admin`).
 *
 * User is retired: the public user area has been removed and such accounts
 * can neither sign in nor be created. The value remains only so an existing
 * row, or the users.role column default ('user'), still loads.
 */
enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Employee = 'employee';
    case User = 'user';

    /**
     * Prefix of the pages shared by every staff role (profile, notifications
     * and task actions).
     */
    public const SHARED_WORKSPACE_PATH = 'workspace';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Administrator',
            self::Employee => 'Employee',
            self::User => 'User',
        };
    }

    /**
     * The named route a user with this role lands on after signing in. The
     * retired User role has no area, so it only ever reaches the sign-in page
     * (which refuses it).
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::SuperAdmin => 'super-admin.dashboard',
            self::Admin => 'admin.dashboard',
            self::Employee => 'employee.dashboard',
            self::User => 'admin.login',
        };
    }

    /**
     * The URL path prefix of the area this staff role works in. It must match
     * the prefix of the role's route group in routes/web.php.
     */
    public function areaPath(): string
    {
        return match ($this) {
            self::SuperAdmin => 'super-admin',
            self::Admin => 'admin',
            self::Employee => 'employee',
            self::User => throw new LogicException('The retired User role has no area.'),
        };
    }

    /**
     * The named route of a task's page in this role's area.
     */
    public function taskRoute(): string
    {
        return $this === self::Employee ? 'employee.tasks.show' : 'admin.tasks.show';
    }

    /**
     * URL path prefixes this role may be returned to after signing in: its
     * own area and the pages every staff role shares (plus the admin panel,
     * which super administrators also use). None for the retired User role.
     *
     * @return list<string>
     */
    public function workspacePaths(): array
    {
        return match (true) {
            $this === self::SuperAdmin => [$this->areaPath(), self::Admin->areaPath(), self::SHARED_WORKSPACE_PATH],
            $this->isStaff() => [$this->areaPath(), self::SHARED_WORKSPACE_PATH],
            default => [],
        };
    }

    /**
     * Company staff, who sign in on the staff sign-in page.
     */
    public function isStaff(): bool
    {
        return $this !== self::User;
    }

    /**
     * Roles that manage employees, projects and tasks.
     */
    public function isAdministrative(): bool
    {
        return $this === self::SuperAdmin || $this === self::Admin;
    }
}
