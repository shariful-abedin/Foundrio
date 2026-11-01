<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where a project stands. `Pending` projects have not started, the design and
 * construction phases are the "ongoing" (active) ones, and `Completed`
 * projects are finished.
 */
enum ProjectStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case InDesign = 'in_design';
    case UnderConstruction = 'under_construction';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InDesign => 'In Design',
            self::UnderConstruction => 'Under Construction',
            self::Completed => 'Completed',
        };
    }

    /**
     * Visual tone used by the status badge component.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'neutral',
            self::InDesign => 'info',
            self::UnderConstruction => 'progress',
            self::Completed => 'success',
        };
    }

    public function isOngoing(): bool
    {
        return in_array($this, self::ongoingStatuses(), true);
    }

    /**
     * Statuses of active projects.
     *
     * @return list<self>
     */
    public static function ongoingStatuses(): array
    {
        return [self::InDesign, self::UnderConstruction];
    }
}
