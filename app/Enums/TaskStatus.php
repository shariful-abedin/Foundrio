<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Task workflow states and the transitions each role may perform.
 *
 * Employees move their own tasks between Pending, In Progress and Completed.
 * Administrators may set any status, including approving completed work or
 * sending it back for revision. Approved tasks are locked for employees.
 */
enum TaskStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case RevisionRequired = 'revision_required';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::RevisionRequired => 'Revision Required',
            self::Approved => 'Approved',
        };
    }

    /**
     * Visual tone used by the status badge component.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'neutral',
            self::InProgress => 'progress',
            self::Completed => 'success',
            self::RevisionRequired => 'danger',
            self::Approved => 'accent',
        };
    }

    /**
     * Statuses the given role may move a task to from this status.
     *
     * @return list<self>
     */
    public function allowedTransitionsFor(UserRole $role): array
    {
        $targets = match ($role) {
            UserRole::SuperAdmin, UserRole::Admin => self::cases(),
            UserRole::Employee => $this === self::Approved ? [] : [self::Pending, self::InProgress, self::Completed],
            UserRole::User => [],
        };

        return array_values(array_filter($targets, fn (self $target): bool => $target !== $this));
    }

    public function canTransitionTo(self $target, UserRole $role): bool
    {
        return in_array($target, $this->allowedTransitionsFor($role), true);
    }

    /**
     * Whether work on the task is still outstanding (used for overdue checks).
     */
    public function isOpen(): bool
    {
        return in_array($this, self::openStatuses(), true);
    }

    /**
     * Whether the task's work is finished.
     */
    public function isDone(): bool
    {
        return in_array($this, self::doneStatuses(), true);
    }

    /**
     * @return list<self>
     */
    public static function openStatuses(): array
    {
        return [self::Pending, self::InProgress, self::RevisionRequired];
    }

    /**
     * @return list<self>
     */
    public static function doneStatuses(): array
    {
        return [self::Completed, self::Approved];
    }
}
