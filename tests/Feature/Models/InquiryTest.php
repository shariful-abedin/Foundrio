<?php

/*
 * Tests for App\Models\Inquiry: the reference shown for a project inquiry.
 *
 * Run: php artisan test tests/Feature/Models/InquiryTest.php
 */

use App\Models\Inquiry;

describe('Inquiry::reference', function () {
    // Expected: id 12 → "#0012" and id 42 → "#0042".
    it('pads the id to four digits after a hash', function (int $id, string $reference) {
        expect((new Inquiry)->forceFill(['id' => $id])->reference())->toBe($reference);
    })->with([[12, '#0012'], [42, '#0042']]);

    // Expected: id 12345 → "#12345" (no digits are cut off).
    it('keeps every digit of a long id', function () {
        expect((new Inquiry)->forceFill(['id' => 12345])->reference())->toBe('#12345');
    });
});
