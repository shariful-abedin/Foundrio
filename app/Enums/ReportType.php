<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Reports the Super Admin can generate and export.
 */
enum ReportType: string
{
    use HasOptions;

    case Financial = 'financial';
    case Projects = 'projects';
    case Employees = 'employees';
    case Activity = 'activity';

    public function label(): string
    {
        return match ($this) {
            self::Financial => 'Financial summary',
            self::Projects => 'Project portfolio',
            self::Employees => 'Workforce performance',
            self::Activity => 'Audit trail',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Financial => 'Revenue, expenses and net result by month and category, with every project’s budget, payments and spending.',
            self::Projects => 'Every project with its status, responsible administrator, approval, schedule, budget and progress.',
            self::Employees => 'Every employee with their department, manager, account status and task performance.',
            self::Activity => 'Who did what and when: the audit log for the chosen period.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Financial => 'wallet',
            self::Projects => 'folder',
            self::Employees => 'users',
            self::Activity => 'clock',
        };
    }

    /**
     * Whether the report covers a date range (the others are a snapshot of now).
     */
    public function usesPeriod(): bool
    {
        return $this === self::Financial || $this === self::Activity;
    }
}
