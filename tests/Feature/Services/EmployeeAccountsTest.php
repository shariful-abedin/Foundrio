<?php

/*
 * Tests for App\Services\EmployeeAccounts: creating, editing, activating and
 * deactivating employee accounts.
 *
 * Run: php artisan test tests/Feature/Services/EmployeeAccountsTest.php
 */

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\EmployeeProfile;
use App\Models\User;
use App\Services\EmployeeAccounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * Account and profile details for a new employee.
 *
 * @return array{0: array{name: string, email: string, password: string}, 1: array<string, mixed>}
 */
function newEmployeeDetails(): array
{
    return [
        ['name' => 'Arif Hossain', 'email' => 'arif@foundrio.test', 'password' => 'Temp0rary!Pass#'],
        ['designation' => 'Site Engineer', 'department' => 'civil_engineering'],
    ];
}

describe('EmployeeAccounts::create', function () {
    // Expected: an active Employee who must change the temporary password, with staff code FDR-#### from their id, managed by the administrator; audited with their email.
    it('creates an active employee with a temporary password, a staff code and the administrator as manager', function () {
        $administrator = User::factory()->admin()->create();
        [$account, $profile] = newEmployeeDetails();

        $employee = app(EmployeeAccounts::class)->create($administrator, $account, $profile, null);

        expect($employee->fresh())
            ->role->toBe(UserRole::Employee)
            ->is_active->toBeTrue()
            ->and($employee->mustChangePassword())->toBeTrue()
            ->and($employee->employeeProfile->employee_code)->toBe(EmployeeProfile::codeFor($employee))
            ->and($employee->employeeProfile->managed_by)->toBe($administrator->id)
            ->and(ActivityLog::where('event', AuditEvent::EmployeeCreated)->sole()->properties)->toBe(['email' => 'arif@foundrio.test']);
    });

    // Expected: the super administrator's chosen manager is used, but an administrator always becomes the manager, whatever id is passed.
    it('uses the chosen manager only when the super administrator creates the account', function () {
        $chosen = User::factory()->admin()->create();
        $administrator = User::factory()->admin()->create();
        [$account, $profile] = newEmployeeDetails();

        $bySuperAdmin = app(EmployeeAccounts::class)->create(User::factory()->superAdmin()->create(), $account, $profile, $chosen->id);
        $byAdmin = app(EmployeeAccounts::class)->create($administrator, [...$account, 'email' => 'second@foundrio.test'], $profile, $chosen->id);

        expect($bySuperAdmin->employeeProfile->managed_by)->toBe($chosen->id)
            ->and($byAdmin->employeeProfile->managed_by)->toBe($administrator->id);
    });
});

describe('EmployeeAccounts::update', function () {
    // Expected: the name changes, the password stays the same, and an administrator cannot move the employee to another manager.
    it('never changes the password and ignores a new manager chosen by an administrator', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $passwordHash = $employee->password;

        app(EmployeeAccounts::class)->update($administrator, $employee, ['name' => 'Arif H.', 'email' => $employee->email], ['designation' => 'Lead'], User::factory()->admin()->create()->id);

        $employee->refresh();
        expect($employee->name)->toBe('Arif H.')
            ->and($employee->password)->toBe($passwordHash)
            ->and(Hash::check('password', $employee->password))->toBeTrue()
            ->and($employee->employeeProfile->managed_by)->toBe($administrator->id);
    });

    // Expected: an employee who had no staff profile gets one, with a staff code, the first time they are edited; audited as EmployeeUpdated.
    it('creates a missing staff profile with a staff code', function () {
        $superAdmin = User::factory()->superAdmin()->create();
        $employee = User::factory()->employee()->create();

        app(EmployeeAccounts::class)->update($superAdmin, $employee, ['name' => $employee->name, 'email' => $employee->email], ['designation' => 'Draftsperson', 'department' => 'architecture'], null);

        expect($employee->fresh()->employeeProfile)
            ->designation->toBe('Draftsperson')
            ->employee_code->toBe(EmployeeProfile::codeFor($employee))
            ->and(ActivityLog::where('event', AuditEvent::EmployeeUpdated)->count())->toBe(1);
    });
});

describe('EmployeeAccounts::setActive', function () {
    // Expected: deactivating returns true, saves is_active = false and logs "Deactivated employee account of …".
    it('deactivates the account and audits it', function () {
        $employee = User::factory()->employee()->create(['name' => 'Arif Hossain']);

        $changed = app(EmployeeAccounts::class)->setActive(User::factory()->admin()->create(), $employee, false);

        expect($changed)->toBeTrue()
            ->and($employee->fresh()->is_active)->toBeFalse()
            ->and(ActivityLog::where('event', AuditEvent::EmployeeDeactivated)->sole()->description)->toBe('Deactivated employee account of Arif Hossain');
    });

    // Expected: setting the status the account already has returns false and writes no audit entry.
    it('does nothing when the account already has that status', function () {
        $employee = User::factory()->employee()->create();

        $changed = app(EmployeeAccounts::class)->setActive(User::factory()->admin()->create(), $employee, true);

        expect($changed)->toBeFalse()
            ->and(ActivityLog::count())->toBe(0);
    });
});
