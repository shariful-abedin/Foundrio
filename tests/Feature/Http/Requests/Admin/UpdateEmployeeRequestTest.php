<?php

/*
 * Tests for App\Http\Requests\Admin\UpdateEmployeeRequest: the form for editing
 * an employee account and staff profile.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/UpdateEmployeeRequestTest.php
 */

use App\Http\Requests\Admin\UpdateEmployeeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

/**
 * A valid "edit employee" form for the given employee (no password field).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function editEmployeeForm(User $employee, array $overrides = []): array
{
    return [
        'name' => 'Arif Hossain',
        'email' => $employee->email,
        'designation' => 'Site Supervisor',
        'department' => 'civil_engineering',
        ...$overrides,
    ];
}

describe('UpdateEmployeeRequest::authorize', function () {
    // Expected: the employee's own manager may edit them.
    it('lets the administrator who manages the employee edit them', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $result = $this->submitFormRequest(UpdateEmployeeRequest::class, editEmployeeForm($employee), $administrator, ['employee' => $employee], 'PUT');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: another administrator gets 404.
    it('answers "not found" to an administrator who does not manage the employee', function () {
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create();

        $result = $this->submitFormRequest(UpdateEmployeeRequest::class, editEmployeeForm($employee), User::factory()->admin()->create(), ['employee' => $employee], 'PUT');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(404);
    });
});

describe('UpdateEmployeeRequest::rules', function () {
    // Expected: keeping the same email address passes, and no password is needed.
    it('lets the employee keep their own email address and asks for no password', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $result = $this->submitFormRequest(UpdateEmployeeRequest::class, editEmployeeForm($employee), $administrator, ['employee' => $employee], 'PUT');

        expect($result->passed())->toBeTrue();
    });

    // Expected: a title saved before the list existed can be kept, but not swapped for another unlisted one.
    it('keeps an employee\'s unlisted designation but refuses a new unlisted one', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $employee->employeeProfile->update(['designation' => 'draftsman']);

        $kept = $this->submitFormRequest(UpdateEmployeeRequest::class, editEmployeeForm($employee, ['designation' => 'draftsman']), $administrator, ['employee' => $employee], 'PUT');
        $changed = $this->submitFormRequest(UpdateEmployeeRequest::class, editEmployeeForm($employee, ['designation' => 'Chief Wizard']), $administrator, ['employee' => $employee], 'PUT');

        expect($kept->passed())->toBeTrue()
            ->and($changed->error('designation'))->toBe('Choose a designation from the list.');
    });

    // Expected: an address that belongs to another account is refused.
    it('refuses an email address that belongs to another account', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $other = User::factory()->employee()->create();

        $result = $this->submitFormRequest(UpdateEmployeeRequest::class, editEmployeeForm($employee, ['email' => $other->email]), $administrator, ['employee' => $employee], 'PUT');

        expect($result->error('email'))->toBe('An account with this email address already exists.');
    });
});

describe('UpdateEmployeeRequest::accountDetails', function () {
    // Expected: only name and email are returned.
    it('returns the name and email address', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $result = $this->submitFormRequest(UpdateEmployeeRequest::class, editEmployeeForm($employee, ['email' => 'new@foundrio.test']), $administrator, ['employee' => $employee], 'PUT');

        expect($result->request->accountDetails())->toBe(['name' => 'Arif Hossain', 'email' => 'new@foundrio.test']);
    });

    // Expected: a password sent with the edit form is ignored, so editing never changes the password.
    it('never passes on a password, even if one is sent', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $result = $this->submitFormRequest(UpdateEmployeeRequest::class, editEmployeeForm($employee, ['password' => 'N3w-Secure-Passw0rd!']), $administrator, ['employee' => $employee], 'PUT');

        expect($result->request->accountDetails())->not->toHaveKey('password');
    });
});
