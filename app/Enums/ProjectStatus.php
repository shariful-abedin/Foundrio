<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case InDesign = 'in_design';
    case UnderConstruction = 'under_construction';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::InDesign => 'In Design',
            self::UnderConstruction => 'Under Construction',
            self::Completed => 'Completed',
        };
    }
}
