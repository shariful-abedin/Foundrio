<?php

/*
 * Tests for App\Http\Requests\Admin\StoreProjectRequest: the form for creating a
 * project and choosing its team.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/StoreProjectRequestTest.php
 */

use App\Http\Requests\Admin\StoreProjectRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

/**
 * A complete, valid "new project" form.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newProjectForm(array $overrides = []): array
{
    return [
        'name' => 'Gulshan Lakeview Residence',
        'client' => 'Lakeview Holdings',
        'category' => 'residential',
        'status' => 'in_design',
        'location' => 'Gulshan 2, Dhaka',
        'summary' => 'A twelve-storey residential tower facing the lake.',
        'description' => 'Full architectural and structural design.',
        'start_date' => '2026-01-01',
        'due_date' => '2027-06-30',
        'budget' => '250000000.00',
        ...$overrides,
    ];
}

describe('StoreProjectRequest::authorize', function () {
    // Expected: both administrator roles may create projects.
    it('lets administrators create projects', function (string $role) {
        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(), User::factory()->{$role}()->create());

        expect($result->authorized)->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: an employee is refused with 403.
    it('refuses employees', function () {
        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(), User::factory()->employee()->create());

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('StoreProjectRequest::rules', function () {
    // Expected: a complete form passes.
    it('accepts a complete form', function () {
        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(), User::factory()->admin()->create());

        expect($result->passed())->toBeTrue();
    });

    // Expected: an unknown category or status and a negative budget are refused.
    it('refuses an unknown category or status and a negative budget', function () {
        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(['category' => 'castle', 'status' => 'dreaming', 'budget' => '-5']), User::factory()->admin()->create());

        expect($result->errors)->toHaveKeys(['category', 'status', 'budget']);
    });
});

describe('StoreProjectRequest::messages', function () {
    // Expected: "The due date cannot be before the start date."
    it('explains that the due date cannot come before the start date', function () {
        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(['start_date' => '2026-06-01', 'due_date' => '2026-05-01']), User::factory()->admin()->create());

        expect($result->error('due_date'))->toBe('The due date cannot be before the start date.');
    });

    // Expected: an administrator who sends a manager gets "Projects you create are always managed by you."
    it('tells an administrator that they always manage the projects they create', function () {
        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(['manager_id' => User::factory()->admin()->create()->id]), User::factory()->admin()->create());

        expect($result->error('manager_id'))->toBe('Projects you create are always managed by you.');
    });
});

describe('StoreProjectRequest::projectDetails', function () {
    // Expected: the ten project fields with their submitted values.
    it('returns the project fields from the form', function () {
        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(), User::factory()->admin()->create());

        expect(array_keys($result->request->projectDetails()))
            ->toBe(['name', 'client', 'category', 'status', 'location', 'summary', 'description', 'start_date', 'due_date', 'budget'])
            ->and($result->request->projectDetails()['name'])->toBe('Gulshan Lakeview Residence');
    });

    // Expected: the team and the manager are not part of the project details.
    it('leaves the team and the manager out', function () {
        $superAdmin = User::factory()->superAdmin()->create();
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(['manager_id' => User::factory()->admin()->create()->id, 'member_ids' => [$employee->id]]), $superAdmin);

        expect($result->request->projectDetails())->not->toHaveKeys(['manager_id', 'member_ids']);
    });
});

describe('StoreProjectRequest::memberIds', function () {
    // Expected: the chosen team member ids, as whole numbers.
    it('returns the chosen team members as integers', function () {
        $administrator = User::factory()->admin()->create();
        $first = User::factory()->managedBy($administrator)->create();
        $second = User::factory()->managedBy($administrator)->create();

        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(['member_ids' => [(string) $first->id, (string) $second->id]]), $administrator);

        expect($result->request->memberIds())->toBe([$first->id, $second->id]);
    });

    // Expected: an empty list when no team members were chosen.
    it('returns an empty list when nobody was chosen', function () {
        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(), User::factory()->admin()->create());

        expect($result->request->memberIds())->toBe([]);
    });
});

describe('StoreProjectRequest::assignableEmployeeIds (protected, via rules)', function () {
    // Expected: an administrator may put their own active employee on the team.
    it('lets an administrator choose their own active employee', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(['member_ids' => [$employee->id]]), $administrator);

        expect($result->passed())->toBeTrue();
    });

    // Expected: another administrator's employee or a deactivated employee gets "Choose team members from your own active employees."
    it('refuses another administrator\'s employee and a deactivated employee', function () {
        $administrator = User::factory()->admin()->create();
        $othersEmployee = User::factory()->managedBy(User::factory()->admin()->create())->create();
        $deactivated = User::factory()->managedBy($administrator)->inactive()->create();

        $result = $this->submitFormRequest(StoreProjectRequest::class, newProjectForm(['member_ids' => [$othersEmployee->id, $deactivated->id]]), $administrator);

        expect($result->error('member_ids.0'))->toBe('Choose team members from your own active employees.')
            ->and($result->error('member_ids.1'))->toBe('Choose team members from your own active employees.');
    });
});
