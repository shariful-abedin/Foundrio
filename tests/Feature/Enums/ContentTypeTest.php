<?php

/*
 * Tests for App\Enums\ContentType: the validation rules applied to each kind of
 * editable website text (Phase 2, Group 3). The rules are run through Laravel's
 * validator, the same way a form would use them.
 *
 * Run: php artisan test tests/Feature/Enums/ContentTypeTest.php
 */

use App\Enums\ContentType;
use Illuminate\Support\Facades\Validator;

describe('ContentType::rules', function () {
    // Expected: every type lets the value be left empty (null passes).
    it('lets every kind of content be left empty', function (ContentType $type) {
        expect(Validator::make(['value' => null], ['value' => $type->rules()])->passes())->toBeTrue();
    })->with(ContentType::cases());

    // Expected: plain text allows 255 characters and refuses 256; long text allows 5000 and
    // refuses 5001.
    it('limits the length of short and long text', function (ContentType $type, int $limit) {
        $passes = fn (string $value): bool => Validator::make(['value' => $value], ['value' => $type->rules()])->passes();

        expect($passes(str_repeat('a', $limit)))->toBeTrue()
            ->and($passes(str_repeat('a', $limit + 1)))->toBeFalse();
    })->with([
        [ContentType::Text, 255],
        [ContentType::Textarea, 5000],
    ]);

    // Expected: an email address passes, "not-an-email" is refused.
    it('accepts only a real email address for email content', function () {
        $passes = fn (string $value): bool => Validator::make(['value' => $value], ['value' => ContentType::Email->rules()])->passes();

        expect($passes('office@foundrio.test'))->toBeTrue()
            ->and($passes('not-an-email'))->toBeFalse();
    });

    // Expected: "+880 (17) 1234-5678" passes; letters or markup such as "<b>017</b>" are refused.
    it('accepts only digits, spaces, +, brackets and dashes for phone content', function () {
        $passes = fn (string $value): bool => Validator::make(['value' => $value], ['value' => ContentType::Phone->rules()])->passes();

        expect($passes('+880 (17) 1234-5678'))->toBeTrue()
            ->and($passes('call 01712345678'))->toBeFalse()
            ->and($passes('<b>017</b>'))->toBeFalse();
    });

    // Expected: an https:// link passes; an http:// link and a javascript: link are refused.
    it('accepts only secure https links for URL content', function () {
        $passes = fn (string $value): bool => Validator::make(['value' => $value], ['value' => ContentType::Url->rules()])->passes();

        expect($passes('https://foundrio.test/projects'))->toBeTrue()
            ->and($passes('http://foundrio.test/projects'))->toBeFalse()
            ->and($passes('javascript:alert(1)'))->toBeFalse();
    });
});
