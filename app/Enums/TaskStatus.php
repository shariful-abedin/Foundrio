<?php

namespace App\Enums;

/**
 * Task workflow states and the transitions each role may perform.
 *
 * PENDING → IN_PROGRESS → COMPLETED → (admin review) → APPROVED
 *                                   ↘ REVISION_REQUIRED → IN_PROGRESS
 */
enum TaskStatus: string
{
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
            self::Completed => 'Submitted for Review',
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
            self::InProgress => 'info',
            self::Completed => 'warning',
            self::RevisionRequired => 'danger',
            self::Approved => 'success',
        };
    }

    /**
     * Statuses the given role may move a task to from this status.
     *
     * @return list<self>
     */
    public function allowedTransitionsFor(UserRole $role): array
    {
        return match ($role) {
            UserRole::Employee => match ($this) {
                self::Pending => [self::InProgress],
                self::InProgress => [self::Completed],
                self::RevisionRequired => [self::InProgress],
                default => [],
            },
            UserRole::Admin => match ($this) {
                self::Completed => [self::Approved, self::RevisionRequired],
                default => [],
            },
        };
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
     * @return list<self>
     */
    public static function openStatuses(): array
    {
        return [self::Pending, self::InProgress, self::RevisionRequired];
    }
}
