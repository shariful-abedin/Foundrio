<?php

/*
 * Tests for App\Http\Requests\StoreProjectInquiryRequest: the public "Start a
 * project" form that visitors fill in.
 *
 * Run: php artisan test tests/Feature/Http/Requests/StoreProjectInquiryRequestTest.php
 */

use App\Http\Requests\StoreProjectInquiryRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

/**
 * A complete, valid inquiry form.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function inquiryForm(array $overrides = []): array
{
    return [
        'name' => 'Ayesha Rahman',
        'email' => 'ayesha@example.com',
        'project_type' => 'residential',
        'subject' => 'Six-storey family residence',
        'project_location' => 'Bashundhara R/A, Dhaka',
        'message' => 'We would like a design for a six-storey home.',
        'budget' => '1_to_5_crore',
        'preferred_contact_method' => 'email',
        ...$overrides,
    ];
}

describe('StoreProjectInquiryRequest::authorize', function () {
    // Expected: a visitor who is not signed in may send an inquiry.
    it('lets a visitor who is not signed in send an inquiry', function () {
        $result = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm());

        expect($result->authorized)->toBeTrue();
    });

    // Expected: a signed-in staff member may also send one.
    it('also lets a signed-in user send an inquiry', function () {
        $result = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm(), User::factory()->employee()->create());

        expect($result->authorized)->toBeTrue();
    });
});

describe('StoreProjectInquiryRequest::rules', function () {
    // Expected: choosing "phone" as the contact method makes the phone number required.
    it('requires a phone number only when the visitor wants a call', function () {
        $byEmail = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm(['preferred_contact_method' => 'email']));
        $byPhone = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm(['preferred_contact_method' => 'phone']));

        expect($byEmail->passed())->toBeTrue()
            ->and($byPhone->errors)->toHaveKey('phone');
    });

    // Expected: an expected start date of today passes, yesterday is refused.
    it('accepts a start date from today onwards only', function () {
        $today = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm(['expected_start_date' => now()->toDateString()]));
        $yesterday = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm(['expected_start_date' => now()->subDay()->toDateString()]));

        expect($today->passed())->toBeTrue()
            ->and($yesterday->errors)->toHaveKey('expected_start_date');
    });
});

describe('StoreProjectInquiryRequest::attributes', function () {
    // Expected: Laravel's built-in messages use the friendly name, e.g. "The company or organization field must not be greater than 150 characters."
    it('uses friendly field names in the standard messages', function () {
        $result = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm(['company' => str_repeat('x', 151)]));

        expect($result->error('company'))->toBe('The company or organization field must not be greater than 150 characters.');
    });

    // Expected: every field in the form has a friendly name.
    it('names every field the form validates', function () {
        $request = new StoreProjectInquiryRequest;

        expect(array_keys($request->attributes()))->toEqualCanonicalizing(array_keys($request->rules()));
    });
});

describe('StoreProjectInquiryRequest::messages', function () {
    // Expected: "Enter a phone number so we can call you, or choose email instead."
    it('explains why a phone number is needed', function () {
        $result = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm(['preferred_contact_method' => 'phone']));

        expect($result->error('phone'))->toBe('Enter a phone number so we can call you, or choose email instead.');
    });

    // Expected: "The expected start date cannot be in the past." and "Enter a valid phone number using digits, spaces, dashes or brackets."
    it('explains what is wrong with the start date and phone number', function () {
        $result = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm([
            'expected_start_date' => now()->subDay()->toDateString(),
            'phone' => 'call me later',
        ]));

        expect($result->error('expected_start_date'))->toBe('The expected start date cannot be in the past.')
            ->and($result->error('phone'))->toBe('Enter a valid phone number using digits, spaces, dashes or brackets.');
    });
});

describe('StoreProjectInquiryRequest::getRedirectUrl (protected)', function () {
    // Expected: after a mistake the visitor is sent back to the form section: /start-a-project#inquiry-form.
    it('sends the visitor back to the form section when something is wrong', function () {
        $result = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm(['email' => '']));

        expect($result->redirectTo)->toBe(route('project-inquiry.create').'#inquiry-form');
    });

    // Expected: the same form-section address is used for every kind of mistake.
    it('uses the form section for any validation error', function () {
        $result = $this->submitFormRequest(StoreProjectInquiryRequest::class, inquiryForm(['budget' => 'a lot']));

        expect($result->redirectTo)->toEndWith('#inquiry-form');
    });
});
