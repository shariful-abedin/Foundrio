<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Estimated budget ranges offered on the project inquiry form, in
 * Bangladeshi taka (1 crore = 100 lakh = 10,000,000).
 */
enum InquiryBudget: string
{
    use HasOptions;

    case UnderTenLakh = 'under_10_lakh';
    case TenToFiftyLakh = '10_to_50_lakh';
    case FiftyLakhToOneCrore = '50_lakh_to_1_crore';
    case OneToFiveCrore = '1_to_5_crore';
    case AboveFiveCrore = 'above_5_crore';
    case Undecided = 'undecided';

    public function label(): string
    {
        return match ($this) {
            self::UnderTenLakh => 'Under BDT 10 lakh',
            self::TenToFiftyLakh => 'BDT 10 lakh – 50 lakh',
            self::FiftyLakhToOneCrore => 'BDT 50 lakh – 1 crore',
            self::OneToFiveCrore => 'BDT 1 crore – 5 crore',
            self::AboveFiveCrore => 'Above BDT 5 crore',
            self::Undecided => 'Not sure yet',
        };
    }
}
