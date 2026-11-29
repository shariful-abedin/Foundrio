<?php

/*
 * Tests for App\Models\Designation: the managed job titles and the grouped
 * choices the employee form offers.
 *
 * Run: php artisan test tests/Feature/Models/DesignationTest.php
 */

use App\Enums\Department;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('the designations migration', function () {
    // Expected: the standard titles exist, under every department.
    it('starts with the standard titles under every department', function () {
        expect(Designation::query()->where('name', 'Site Engineer')->value('department'))->toBe(Department::Construction)
            ->and(Designation::query()->distinct()->pluck('department'))->toHaveCount(count(Department::cases()));
    });
});

describe('Designation::employeeProfiles', function () {
    // Expected: profiles are matched by the title text.
    it('finds the employees who hold the title', function () {
        $holder = User::factory()->managedBy(null)->create();
        $holder->employeeProfile->update(['designation' => 'Surveyor']);
        User::factory()->managedBy(null)->create()->employeeProfile->update(['designation' => 'Architect']);

        $surveyor = Designation::query()->where('name', 'Surveyor')->firstOrFail();

        expect($surveyor->employeeProfiles()->pluck('user_id')->all())->toBe([$holder->id]);
    });
});

describe('Designation::groupedOptions', function () {
    // Expected: groups follow the department order, and a new title appears under its department.
    it('groups the titles under their departments, in department order', function () {
        Designation::factory()->in(Department::Mep)->create(['name' => 'BIM Coordinator']);

        $groups = Designation::groupedOptions();

        expect(array_keys($groups))->toBe(array_map(fn (Department $department): string => $department->label(), Department::cases()))
            ->and($groups['MEP Engineering'])->toHaveKey('BIM Coordinator')
            ->and($groups['Construction'])->toHaveKey('Site Engineer');
    });

    // Expected: a title the list does not have comes first, so editing does not lose it.
    it('offers an unlisted current title first', function () {
        $groups = Designation::groupedOptions('Employee');

        expect(array_key_first($groups))->toBe('Current designation')
            ->and($groups['Current designation'])->toBe(['Employee' => 'Employee']);
    });

    // Expected: a listed current title, or none, adds no extra group.
    it('adds no extra group for a listed or empty title', function (?string $current) {
        expect(Designation::groupedOptions($current))->not->toHaveKey('Current designation');
    })->with([
        'a listed title' => ['Architect'],
        'no title' => [null],
        'an empty title' => [''],
    ]);
});
