<?php

/*
 * Tests for App\Enums\InquiryType: the names of the two kinds of website
 * inquiry (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/InquiryTypeTest.php
 */

use App\Enums\InquiryType;

describe('InquiryType::label', function () {
    // Expected: Contact → "General Enquiry" and Quote → "Quote Request".
    it('names both kinds of inquiry', function (InquiryType $type, string $label) {
        expect($type->label())->toBe($label);
    })->with([
        [InquiryType::Contact, 'General Enquiry'],
        [InquiryType::Quote, 'Quote Request'],
    ]);

    // Expected: the stored value "quote" reads back as "Quote Request" and "contact" as
    // "General Enquiry", so the two kinds never share a name.
    it('reads stored values back as two different names', function () {
        expect(InquiryType::from('quote')->label())->toBe('Quote Request')
            ->and(InquiryType::from('contact')->label())->toBe('General Enquiry')
            ->and(InquiryType::Quote->label())->not->toBe(InquiryType::Contact->label());
    });
});
