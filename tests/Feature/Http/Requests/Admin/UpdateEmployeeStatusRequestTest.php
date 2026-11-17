<?php

/*
 * Tests for App\Http\Requests\Admin\UpdateEmployeeStatusRequest: activating or
 * deactivating an employee account.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/UpdateEmployeeStatusRequestTest.php
 */

use App\Http\Requests\Admin\UpdateEmployeeStatusRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('UpdateEmployeeStatusRequest::authorize', function () {
    // Expected: the employee's own manager may change their status.
    it('lets the administrator who manages the employee change their status', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(UpdateEmployeeStatusRequest::class, ['is_active' => '0'], $administrator, ['employee' => User::factory()->managedBy($administrator)->create()], 'PATCH');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: another administrator gets 404, so the employee's existence is not revealed.
    it('answers "not found" to an administrator who does not manage the employee', function () {
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create();

        $result = $this->submitFormRequest(UpdateEmployeeStatusRequest::class, ['is_active' => '0'], User::factory()->admin()->create(), ['employee' => $employee], 'PATCH');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(404);
    });
});

describe('UpdateEmployeeStatusRequest::rules', function () {
    // Expected: true and false values pass.
    it('accepts an on or off value', function (mixed $value) {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(UpdateEmployeeStatusRequest::class, ['is_active' => $value], $administrator, ['employee' => User::factory()->managedBy($administrator)->create()], 'PATCH');

        expect($result->passed())->toBeTrue();
    })->with(['1', '0', true, false]);

    // Expected: a missing value or "yes please" fails on "is_active".
    it('refuses a missing or unclear status', function (array $input) {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(UpdateEmployeeStatusRequest::class, $input, $administrator, ['employee' => User::factory()->managedBy($administrator)->create()], 'PATCH');

        expect($result->errors)->toHaveKey('is_active');
    })->with([
        'missing' => [[]],
        'not true or false' => [['is_active' => 'yes please']],
    ]);
});
