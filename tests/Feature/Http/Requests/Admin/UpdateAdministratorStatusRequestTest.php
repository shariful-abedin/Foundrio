<?php

/*
 * Tests for App\Http\Requests\Admin\UpdateAdministratorStatusRequest: activating
 * or deactivating an administrator account.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/UpdateAdministratorStatusRequestTest.php
 */

use App\Http\Requests\Admin\UpdateAdministratorStatusRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('UpdateAdministratorStatusRequest::authorize', function () {
    // Expected: the super administrator may change an administrator's status.
    it('lets the super administrator change an administrator\'s status', function () {
        $result = $this->submitFormRequest(UpdateAdministratorStatusRequest::class, ['is_active' => '0'], User::factory()->superAdmin()->create(), ['administrator' => User::factory()->admin()->create()], 'PATCH');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: another administrator is refused with 403.
    it('refuses another administrator', function () {
        $result = $this->submitFormRequest(UpdateAdministratorStatusRequest::class, ['is_active' => '0'], User::factory()->admin()->create(), ['administrator' => User::factory()->admin()->create()], 'PATCH');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('UpdateAdministratorStatusRequest::rules', function () {
    // Expected: "1" and "0" (from a form) and true and false (from JSON) are accepted as an on/off value.
    it('accepts the on and off values a form or API sends', function (mixed $value) {
        $result = $this->submitFormRequest(UpdateAdministratorStatusRequest::class, ['is_active' => $value], User::factory()->superAdmin()->create(), ['administrator' => User::factory()->admin()->create()], 'PATCH');

        expect($result->passed())->toBeTrue();
    })->with(['1', '0', true, false]);

    // Expected: a missing value or a word like "maybe" fails on "is_active".
    it('refuses a missing or unclear status', function (array $input) {
        $result = $this->submitFormRequest(UpdateAdministratorStatusRequest::class, $input, User::factory()->superAdmin()->create(), ['administrator' => User::factory()->admin()->create()], 'PATCH');

        expect($result->errors)->toHaveKey('is_active');
    })->with([
        'missing' => [[]],
        'not true or false' => [['is_active' => 'maybe']],
    ]);
});
