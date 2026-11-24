<?php

/*
 * Tests for App\Enums\ContactMethod: the label and icon shown for the client's
 * preferred contact method on a project inquiry (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/ContactMethodTest.php
 */

use App\Enums\ContactMethod;

describe('ContactMethod::label', function () {
    // Expected: Email → "Email" and Phone → "Phone".
    it('names each contact method for display', function (ContactMethod $method, string $label) {
        expect($method->label())->toBe($label);
    })->with([
        [ContactMethod::Email, 'Email'],
        [ContactMethod::Phone, 'Phone'],
    ]);

    // Expected: the value stored in the database ("phone") reads back as the label "Phone".
    it('gives the right label for a value read back from the database', function () {
        expect(ContactMethod::from('phone')->label())->toBe('Phone')
            ->and(ContactMethod::from('email')->label())->toBe('Email');
    });
});

describe('ContactMethod::icon', function () {
    // Expected: Email → the "mail" icon and Phone → the "phone" icon.
    it('picks the matching icon for each contact method', function (ContactMethod $method, string $icon) {
        expect($method->icon())->toBe($icon);
    })->with([
        [ContactMethod::Email, 'mail'],
        [ContactMethod::Phone, 'phone'],
    ]);

    // Expected: every icon name is one the x-icon component can draw (it has an @case for it),
    // so no contact method ever shows an empty icon.
    it('only uses icons that the icon component can draw', function (ContactMethod $method) {
        // The icon component lists the icons it draws as @case('name') entries.
        $iconComponent = (string) file_get_contents(__DIR__.'/../../../resources/views/components/icon.blade.php');
        preg_match_all("/@case\\('([a-z-]+)'\\)/", $iconComponent, $matches);

        expect($matches[1])->toContain($method->icon());
    })->with(ContactMethod::cases());
});
