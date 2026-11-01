<?php

namespace App\Enums;

/**
 * Application roles. The role is stored as a string, so another role can be
 * added here without changing the users table.
 *
 * Super administrators, administrators and employees are company staff and
 * sign in at /admin/login. Super administrator accounts can only be created
 * from the command line (`php artisan user:create --role=super_admin`).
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
     * The named route a user with this role lands on after signing in.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::SuperAdmin, self::Admin => 'admin.dashboard',
            self::Employee => 'employee.dashboard',
            self::User => 'account.dashboard',
        };
    }

    /**
     * The URL path prefix of the area this role works in. It must match the
     * prefix of the role's route group in routes/web.php.
     */
    public function areaPath(): string
    {
        return match ($this) {
            self::SuperAdmin, self::Admin => 'admin',
            self::Employee => 'employee',
            self::User => 'account',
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
     * own area and, for staff, the pages every staff role shares.
     *
     * @return list<string>
     */
    public function workspacePaths(): array
    {
        return $this->isStaff() ? [$this->areaPath(), self::SHARED_WORKSPACE_PATH] : [$this->areaPath()];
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

    /**
     * Path patterns of every page that belongs to staff. Guests reaching one
     * are sent to the staff sign-in page.
     *
     * @return list<string>
     */
    public static function staffPathPatterns(): array
    {
        return collect([self::Admin->areaPath(), self::Employee->areaPath(), self::SHARED_WORKSPACE_PATH])
            ->flatMap(fn (string $path): array => [$path, $path.'/*'])
            ->all();
    }
}
