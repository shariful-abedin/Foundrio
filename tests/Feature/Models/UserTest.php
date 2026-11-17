<?php

/*
 * Tests for App\Models\User: role checks, password and two-factor state, and
 * performance statistics.
 *
 * Run: php artisan test tests/Feature/Models/UserTest.php
 */

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function userWithRole(UserRole $role): User
{
    return User::factory()->make(['role' => $role]);
}

function withStatistics(User $employee): User
{
    return User::query()->whereKey($employee->id)->withTaskStatistics()->sole();
}

describe('User::isSuperAdmin', function () {
    // Expected: true for a super admin.
    it('is true only for a super administrator', function () {
        expect(userWithRole(UserRole::SuperAdmin)->isSuperAdmin())->toBeTrue();
    });

    // Expected: false for admin, employee and the retired User role.
    it('is false for every other role', function (UserRole $role) {
        expect(userWithRole($role)->isSuperAdmin())->toBeFalse();
    })->with([UserRole::Admin, UserRole::Employee, UserRole::User]);
});

describe('User::isAdmin', function () {
    // Expected: true for an admin.
    it('is true for the Administrator role', function () {
        expect(userWithRole(UserRole::Admin)->isAdmin())->toBeTrue();
    });

    // Expected: false for super admin, employee and User.
    it('is strictly the Administrator role, not a super administrator', function (UserRole $role) {
        expect(userWithRole($role)->isAdmin())->toBeFalse();
    })->with([UserRole::SuperAdmin, UserRole::Employee, UserRole::User]);
});

describe('User::hasAdministrativeRole', function () {
    // Expected: true for both administrator roles.
    it('covers super administrators and administrators', function (UserRole $role) {
        expect(userWithRole($role)->hasAdministrativeRole())->toBeTrue();
    })->with([UserRole::SuperAdmin, UserRole::Admin]);

    // Expected: false for employee and User.
    it('excludes employees and the retired User role', function (UserRole $role) {
        expect(userWithRole($role)->hasAdministrativeRole())->toBeFalse();
    })->with([UserRole::Employee, UserRole::User]);
});

describe('User::isStaff', function () {
    // Expected: true for super admin, admin and employee.
    it('is true for every staff role', function (UserRole $role) {
        expect(userWithRole($role)->isStaff())->toBeTrue();
    })->with([UserRole::SuperAdmin, UserRole::Admin, UserRole::Employee]);

    // Expected: returns false.
    it('is false for an account with the retired User role', function () {
        expect(userWithRole(UserRole::User)->isStaff())->toBeFalse();
    });
});

describe('User::isEmployee', function () {
    // Expected: returns true.
    it('is true for an employee', function () {
        expect(userWithRole(UserRole::Employee)->isEmployee())->toBeTrue();
    });

    // Expected: false for super admin and admin.
    it('is false for administrators', function (UserRole $role) {
        expect(userWithRole($role)->isEmployee())->toBeFalse();
    })->with([UserRole::SuperAdmin, UserRole::Admin]);
});

describe('User::hasRole', function () {
    // Expected: true when asked about the user's own role.
    it('matches the account\'s own role', function () {
        expect(userWithRole(UserRole::Employee)->hasRole(UserRole::Employee))->toBeTrue();
    });

    // Expected: false for every other role.
    it('does not match any other role', function (UserRole $other) {
        expect(userWithRole(UserRole::Employee)->hasRole($other))->toBeFalse();
    })->with([UserRole::SuperAdmin, UserRole::Admin, UserRole::User]);
});

describe('User::mustChangePassword', function () {
    // Expected: returns true.
    it('is true for an account still using its temporary password', function () {
        expect(User::factory()->withTemporaryPassword()->make()->mustChangePassword())->toBeTrue();
    });

    // Expected: returns false.
    it('is false once the user has chosen their own password', function () {
        expect(User::factory()->make(['password_changed_at' => now()->subDay()])->mustChangePassword())->toBeFalse();
    });
});

describe('User::hasTwoFactorEnabled', function () {
    // Expected: returns true.
    it('is true once a secret exists and has been confirmed', function () {
        $user = User::factory()->make();
        $user->forceFill(['two_factor_secret' => encrypt('secret'), 'two_factor_confirmed_at' => now()]);

        expect($user->hasTwoFactorEnabled())->toBeTrue();
    });

    // Expected: false in all three incomplete set-ups.
    it('is false without a secret, or with a secret that was never confirmed', function (?string $secret, bool $confirmed) {
        $user = User::factory()->make();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => $confirmed ? now() : null]);

        expect($user->hasTwoFactorEnabled())->toBeFalse();
    })->with([
        'no secret' => [null, false],
        'unconfirmed secret' => ['secret', false],
        'confirmed without a secret' => [null, true],
    ]);
});

describe('User::completionRate', function () {
    // Expected: 2 of 3 tasks done → 67.
    it('is the rounded share of assigned tasks that are done', function () {
        $employee = User::factory()->employee()->create();
        Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create();
        Task::factory()->status(TaskStatus::Approved)->assignedTo($employee)->create();
        Task::factory()->assignedTo($employee)->create();

        expect(withStatistics($employee)->completionRate())->toBe(67);
    });

    // Expected: 0 for a busy employee with nothing done; null for an employee with no
    // tasks.
    it('is 0 when nothing is done and null when nothing is assigned', function () {
        $busy = User::factory()->employee()->create();
        Task::factory()->count(2)->assignedTo($busy)->create();
        $idle = User::factory()->employee()->create();

        expect(withStatistics($busy)->completionRate())->toBe(0)
            ->and(withStatistics($idle)->completionRate())->toBeNull();
    });

    // Expected: returns 100.
    it('is 100 when every assigned task is done', function () {
        $employee = User::factory()->employee()->create();
        Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create();

        expect(withStatistics($employee)->completionRate())->toBe(100);
    });
});

describe('User::onTimeRate', function () {
    // Expected: 1 of 2 finished tasks on time → 50.
    it('is the share of done tasks completed by their deadline', function () {
        $employee = User::factory()->employee()->create();
        Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create(['deadline' => now()->addDay()]);
        Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create(['deadline' => now()->subDay()]);

        expect(withStatistics($employee)->onTimeRate())->toBe(50);
    });

    // Expected: returns null (no figure yet).
    it('is null until at least one task is done, ignoring open work', function () {
        $employee = User::factory()->employee()->create();
        Task::factory()->assignedTo($employee)->create();

        expect(withStatistics($employee)->onTimeRate())->toBeNull();
    });
});

describe('User::initials', function () {
    // Expected: "Arif Hossain" → "AH", "farhana kabir rahman" → "FK", extra spaces
    // ignored, accents kept.
    it('takes the first letter of the first two words, in capitals', function (string $name, string $initials) {
        expect(User::factory()->make(['name' => $name])->initials())->toBe($initials);
    })->with([
        ['Arif Hossain', 'AH'],
        ['farhana kabir rahman', 'FK'],
        ['  Rajin   Ahmed  ', 'RA'],
        ['Ábel Örs', 'ÁÖ'],
    ]);

    // Expected: "Rajin" → "R".
    it('uses a single letter for a one-word name', function () {
        expect(User::factory()->make(['name' => 'Rajin'])->initials())->toBe('R');
    });
});
