<?php

/*
 * Tests for App\Http\Resources\EmployeeResource: the JSON shape of an employee
 * in the API.
 *
 * Run: php artisan test tests/Feature/Http/Resources/EmployeeResourceTest.php
 */

use App\Http\Resources\EmployeeResource;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

describe('EmployeeResource::toArray', function () {
    // Expected: an employee with no staff profile is returned with null profile fields, not an error.
    it('shows an employee without a staff profile with empty profile fields instead of failing', function () {
        $employee = User::factory()->employee()->create();

        $data = (new EmployeeResource($employee))->toArray(new Request);

        expect($data)->toMatchArray([
            'id' => $employee->id,
            'phone' => null,
            'designation' => null,
            'department' => null,
            'employee_code' => null,
            'joined_on' => null,
            'manager' => null,
            'must_change_password' => false,
        ]);
    });

    // Expected: exactly the 14 documented keys, the date as "2024-03-15", and the manager as {id, name} only.
    it('exposes only the documented fields, with dates and enums flattened and the manager reduced to id and name', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->employee()->withTemporaryPassword()->create();
        $profile = EmployeeProfile::factory()->for($employee)->managedBy($administrator)->create(['joined_on' => '2024-03-15']);

        $data = (new EmployeeResource($employee->fresh()))->toArray(new Request);

        expect(array_keys($data))->toBe([
            'id', 'name', 'email', 'phone', 'designation', 'department', 'employee_code', 'joined_on',
            'address', 'manager', 'is_active', 'must_change_password', 'created_at', 'updated_at',
        ])
            ->and($data['department'])->toBe($profile->department->value)
            ->and($data['joined_on'])->toBe('2024-03-15')
            ->and($data['manager'])->toBe(['id' => $administrator->id, 'name' => $administrator->name])
            ->and($data['must_change_password'])->toBeTrue();
    });
});
