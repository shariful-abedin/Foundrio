<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ProjectCategory: string
{
    use HasOptions;

    case Commercial = 'commercial';
    case Residential = 'residential';
    case Industrial = 'industrial';
    case Infrastructure = 'infrastructure';
    case Hospitality = 'hospitality';
    case Institutional = 'institutional';
    case Interior = 'interior';
    case Renovation = 'renovation';

    public function label(): string
    {
        return match ($this) {
            self::Commercial => 'Commercial',
            self::Residential => 'Residential',
            self::Industrial => 'Industrial',
            self::Infrastructure => 'Infrastructure',
            self::Hospitality => 'Hospitality',
            self::Institutional => 'Institutional',
            self::Interior => 'Interior Design',
            self::Renovation => 'Renovation',
        };
    }
}
