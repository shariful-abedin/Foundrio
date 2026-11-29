<?php

/*
 * Tests for App\Http\Requests\Admin\StoreEmployeeRequest: the form for creating
 * an employee account and staff profile.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/StoreEmployeeRequestTest.php
 */

use App\Http\Requests\Admin\StoreEmployeeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

/**
 * A complete, valid "new employee" form, as an administrator sends it.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newEmployeeForm(array $overrides = []): array
{
    return [
        'name' => 'Arif Hossain',
        'email' => 'arif@foundrio.test',
        'password' => 'Temp0rary!Pass#',
        'password_confirmation' => 'Temp0rary!Pass#',
        'designation' => 'Site Engineer',
        'department' => 'civil_engineering',
        'phone' => '+880 1711-000000',
        'joined_on' => '2025-01-15',
        'address' => 'Banani, Dhaka',
        ...$overrides,
    ];
}

describe('StoreEmployeeRequest::authorize', function () {
    // Expected: both administrator roles may create employees.
    it('lets both administrator roles create employees', function (string $role) {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(), User::factory()->{$role}()->create());

        expect($result->authorized)->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: an employee is refused with 403.
    it('refuses employees', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(), User::factory()->employee()->create());

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('StoreEmployeeRequest::rules', function () {
    // Expected: a complete form passes for an administrator.
    it('accepts a complete form', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(), User::factory()->admin()->create());

        expect($result->passed())->toBeTrue();
    });

    // Expected: name, email, password, designation and department are all reported as missing.
    it('requires the account and the main profile fields', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, [], User::factory()->admin()->create());

        expect($result->errors)->toHaveKeys(['name', 'email', 'password', 'designation', 'department']);
    });
});

describe('StoreEmployeeRequest::profileRules (protected, via rules)', function () {
    // Expected: a phone number with letters, a joining date in the future and an unknown department are refused.
    it('checks the phone number, joining date and department', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm([
            'phone' => 'call me',
            'joined_on' => now()->addDay()->toDateString(),
            'department' => 'sales',
        ]), User::factory()->admin()->create());

        expect($result->errors)->toHaveKeys(['phone', 'joined_on', 'department']);
    });

    // Expected: a title from the designation list passes; anything typed by hand is refused.
    it('accepts only a designation from the list', function (string $designation, bool $passes) {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(['designation' => $designation]), User::factory()->admin()->create());

        expect($result->passed())->toBe($passes);

        if (! $passes) {
            expect($result->error('designation'))->toBe('Choose a designation from the list.');
        }
    })->with([
        'a listed title' => ['Quantity Surveyor', true],
        'a title that is not listed' => ['Chief Wizard', false],
        'a listed title in the wrong case' => ['site engineer', false],
    ]);

    // Expected: a super admin may choose an active administrator as manager, but not a deactivated one.
    it('lets the super administrator choose only an active administrator as manager', function () {
        $superAdmin = User::factory()->superAdmin()->create();
        $active = User::factory()->admin()->create();
        $inactive = User::factory()->admin()->inactive()->create();

        $withActive = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(['manager_id' => $active->id]), $superAdmin);
        $withInactive = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(['manager_id' => $inactive->id]), $superAdmin);

        expect($withActive->passed())->toBeTrue()
            ->and($withInactive->error('manager_id'))->toBe('Choose an active administrator.');
    });
});

describe('StoreEmployeeRequest::messages', function () {
    // Expected: "Use only digits, spaces and the characters + ( ) -." for a phone number with letters.
    it('explains which characters a phone number may contain', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(['phone' => '01711-ABC']), User::factory()->admin()->create());

        expect($result->error('phone'))->toBe('Use only digits, spaces and the characters + ( ) -.');
    });

    // Expected: an administrator who sends a manager gets "Employees you create are always managed by you."
    it('tells an administrator that they always manage the employees they create', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(['manager_id' => User::factory()->admin()->create()->id]), User::factory()->admin()->create());

        expect($result->error('manager_id'))->toBe('Employees you create are always managed by you.');
    });
});

describe('StoreEmployeeRequest::accountDetails', function () {
    // Expected: exactly name, email and password, ready to create the account.
    it('returns the name, email and temporary password', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(), User::factory()->admin()->create());

        expect($result->request->accountDetails())->toBe([
            'name' => 'Arif Hossain',
            'email' => 'arif@foundrio.test',
            'password' => 'Temp0rary!Pass#',
        ]);
    });

    // Expected: an extra "role" or "is_active" field sent with the form is not included.
    it('never includes fields that are not part of the account form', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(['role' => 'super_admin', 'is_active' => '0']), User::factory()->admin()->create());

        expect($result->request->accountDetails())->not->toHaveKeys(['role', 'is_active']);
    });
});

describe('StoreEmployeeRequest::profileDetails', function () {
    // Expected: designation, department, phone, joined_on and address, with the submitted values.
    it('returns the staff profile fields', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(), User::factory()->admin()->create());

        expect($result->request->profileDetails())->toBe([
            'designation' => 'Site Engineer',
            'department' => 'civil_engineering',
            'phone' => '+880 1711-000000',
            'joined_on' => '2025-01-15',
            'address' => 'Banani, Dhaka',
        ]);
    });

    // Expected: the chosen manager is not part of the profile details (the controller decides it separately).
    it('leaves the manager out of the profile details', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(['manager_id' => User::factory()->admin()->create()->id]), User::factory()->superAdmin()->create());

        expect($result->request->profileDetails())->not->toHaveKey('manager_id');
    });
});

describe('StoreEmployeeRequest::prepareForValidation (protected)', function () {
    // Expected: " Arif@Foundrio.TEST " becomes "arif@foundrio.test".
    it('trims the email address and stores it in lower case', function () {
        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(['email' => ' Arif@Foundrio.TEST ']), User::factory()->admin()->create());

        expect($result->request->validated('email'))->toBe('arif@foundrio.test');
    });

    // Expected: "ARIF@foundrio.test" is recognised as an existing account and refused.
    it('spots an existing address even when it is typed in capitals', function () {
        User::factory()->employee()->create(['email' => 'arif@foundrio.test']);

        $result = $this->submitFormRequest(StoreEmployeeRequest::class, newEmployeeForm(['email' => 'ARIF@foundrio.test']), User::factory()->admin()->create());

        expect($result->error('email'))->toBe('An account with this email address already exists.');
    });
});
