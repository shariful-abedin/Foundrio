<?php

/*
 * Tests for App\Models\EmployeeProfile: the employee account a staff profile belongs to
 * and the administrator who manages the employee (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/EmployeeProfileRelationsTest.php
 */

use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('EmployeeProfile::user', function () {
    // Expected: the profile's user is the employee account stored in user_id.
    it('is the employee account the profile describes', function () {
        $employee = User::factory()->employee()->create();

        $profile = EmployeeProfile::factory()->for($employee)->create();

        expect($profile->fresh()->user->id)->toBe($employee->id)
            ->and($profile->fresh()->user->isEmployee())->toBeTrue();
    });

    // Expected: when two profiles are loaded together, each gets its own account.
    it('gives each profile its own account when loaded together', function () {
        [$first, $second] = User::factory()->employee()->count(2)->create();
        $firstProfile = EmployeeProfile::factory()->for($first)->create();
        $secondProfile = EmployeeProfile::factory()->for($second)->create();

        $profiles = EmployeeProfile::query()->with('user')->get()->keyBy('id');

        expect($profiles[$firstProfile->id]->user->id)->toBe($first->id)
            ->and($profiles[$secondProfile->id]->user->id)->toBe($second->id);
    });
});

describe('EmployeeProfile::manager', function () {
    // Expected: the manager is the administrator stored in managed_by.
    it('is the administrator responsible for the employee', function () {
        $administrator = User::factory()->admin()->create();

        $profile = EmployeeProfile::factory()->managedBy($administrator)->create();

        expect($profile->fresh()->manager->id)->toBe($administrator->id);
    });

    // Expected: the manager is still returned after their account is soft-deleted.
    it('still names the manager after their account has been deleted', function () {
        $administrator = User::factory()->admin()->create();
        $profile = EmployeeProfile::factory()->managedBy($administrator)->create();

        $administrator->delete();

        expect($profile->fresh()->manager)->not->toBeNull()
            ->and($profile->fresh()->manager->trashed())->toBeTrue();
    });

    // Expected: an employee without a managing administrator has no manager (null).
    it('is empty for an employee nobody manages yet', function () {
        expect(EmployeeProfile::factory()->managedBy(null)->create()->fresh()->manager)->toBeNull();
    });
});
