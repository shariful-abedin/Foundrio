<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Contacted = 'contacted';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Read => 'Read',
            self::Contacted => 'Contacted',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Read => 'neutral',
            self::Contacted => 'success',
        };
    }
}
