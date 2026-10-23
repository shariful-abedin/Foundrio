<?php

namespace App\Enums;

/**
 * Application roles. The role is stored as a string, so another role can be
 * added here without changing the users table.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Employee = 'employee';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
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
            self::Admin => 'admin.dashboard',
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
            self::Admin => 'admin',
            self::Employee => 'employee',
            self::User => 'account',
        };
    }
}
