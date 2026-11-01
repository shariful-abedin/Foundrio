<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Where an inquiry stands in the office's follow-up. New submissions start
 * as `New`; administrators move them on from the admin panel.
 */
enum InquiryStatus: string
{
    use HasOptions;

    case New = 'new';
    case Reviewed = 'reviewed';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Reviewed => 'Reviewed',
            self::InProgress => 'In progress',
            self::Completed => 'Completed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Reviewed => 'neutral',
            self::InProgress => 'progress',
            self::Completed => 'success',
        };
    }
}
