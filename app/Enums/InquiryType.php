<?php

namespace App\Enums;

enum InquiryType: string
{
    case Contact = 'contact';
    case Quote = 'quote';

    public function label(): string
    {
        return match ($this) {
            self::Contact => 'General Enquiry',
            self::Quote => 'Quote Request',
        };
    }
}
