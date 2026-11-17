<?php

/*
 * Tests for App\Http\Requests\Workspace\UpdateProfileRequest: staff editing their
 * own name and contact details.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Workspace/UpdateProfileRequestTest.php
 */

use App\Http\Requests\Workspace\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('UpdateProfileRequest::authorize', function () {
    // Expected: every staff role may edit their own profile.
    it('lets every staff member edit their profile', function (string $role) {
        $result = $this->submitFormRequest(UpdateProfileRequest::class, ['name' => 'New Name'], User::factory()->{$role}()->create(), method: 'PUT');

        expect($result->authorized)->toBeTrue();
    })->with(['superAdmin', 'admin', 'employee']);

    // Expected: an account with the retired User role, or a guest, is refused with 403.
    it('refuses accounts without a staff role and guests', function () {
        $retired = $this->submitFormRequest(UpdateProfileRequest::class, ['name' => 'New Name'], User::factory()->create(), method: 'PUT');
        $guest = $this->submitFormRequest(UpdateProfileRequest::class, ['name' => 'New Name'], method: 'PUT');

        expect($retired->authorized)->toBeFalse()
            ->and($guest->authorized)->toBeFalse();
    });
});

describe('UpdateProfileRequest::rules', function () {
    // Expected: a name with phone, address and a short bio passes.
    it('accepts a name and contact details', function () {
        $result = $this->submitFormRequest(UpdateProfileRequest::class, [
            'name' => 'Arif Hossain',
            'phone' => '+880 (17) 1100-0000',
            'address' => 'Banani, Dhaka',
            'bio' => 'Structural detailing.',
        ], User::factory()->employee()->create(), method: 'PUT');

        expect($result->passed())->toBeTrue();
    });

    // Expected: an empty name and a bio over 1000 characters are refused.
    it('requires a name and limits the bio to 1000 characters', function () {
        $result = $this->submitFormRequest(UpdateProfileRequest::class, ['name' => '', 'bio' => str_repeat('b', 1001)], User::factory()->employee()->create(), method: 'PUT');

        expect($result->errors)->toHaveKeys(['name', 'bio']);
    });
});

describe('UpdateProfileRequest::messages', function () {
    // Expected: "Use only digits, spaces and the characters + ( ) -." for a phone number with letters.
    it('explains which characters a phone number may contain', function () {
        $result = $this->submitFormRequest(UpdateProfileRequest::class, ['name' => 'Arif Hossain', 'phone' => 'ext. 42'], User::factory()->employee()->create(), method: 'PUT');

        expect($result->error('phone'))->toBe('Use only digits, spaces and the characters + ( ) -.');
    });

    // Expected: every custom message belongs to a field that has a rule.
    it('only has messages for fields that are validated', function () {
        $request = new UpdateProfileRequest;

        foreach (array_keys($request->messages()) as $key) {
            expect($request->rules())->toHaveKey(explode('.', $key)[0]);
        }
    });
});
