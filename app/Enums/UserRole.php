<?php

namespace App\Enums;

/**
 * Application roles. A future "Client" role can be added here without
 * changing the users table, because the role is stored as a string.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Employee = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Employee => 'Employee',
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
        };
    }
}
