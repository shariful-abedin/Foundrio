<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum InquiryProjectType: string
{
    use HasOptions;

    case Architecture = 'architecture';
    case InteriorDesign = 'interior_design';
    case Construction = 'construction';
    case Renovation = 'renovation';
    case Commercial = 'commercial';
    case Residential = 'residential';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Architecture => 'Architecture',
            self::InteriorDesign => 'Interior Design',
            self::Construction => 'Construction',
            self::Renovation => 'Renovation',
            self::Commercial => 'Commercial Project',
            self::Residential => 'Residential Project',
            self::Other => 'Other',
        };
    }
}
