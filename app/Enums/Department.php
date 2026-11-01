<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Department: string
{
    use HasOptions;

    case Architecture = 'architecture';
    case StructuralEngineering = 'structural_engineering';
    case CivilEngineering = 'civil_engineering';
    case Mep = 'mep';
    case InteriorDesign = 'interior_design';
    case ProjectManagement = 'project_management';
    case Construction = 'construction';
    case Administration = 'administration';

    public function label(): string
    {
        return match ($this) {
            self::Architecture => 'Architecture',
            self::StructuralEngineering => 'Structural Engineering',
            self::CivilEngineering => 'Civil Engineering',
            self::Mep => 'MEP Engineering',
            self::InteriorDesign => 'Interior Design',
            self::ProjectManagement => 'Project Management',
            self::Construction => 'Construction',
            self::Administration => 'Administration',
        };
    }
}
