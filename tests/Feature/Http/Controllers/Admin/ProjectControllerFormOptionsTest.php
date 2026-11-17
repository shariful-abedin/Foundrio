<?php

/*
 * Tests for App\Http\Controllers\Admin\ProjectController::formOptions: the
 * drop-down choices on the project form. It is private, so it is tested
 * through the "new project" page.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerFormOptionsTest.php
 */

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ProjectController::formOptions (private, via the new project form)', function () {
    // Expected: every project category and every project status is offered, with its readable label.
    it('offers every category and status', function () {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.projects.create'))
            ->assertViewHas('categories', ProjectCategory::options())
            ->assertViewHas('statuses', ProjectStatus::options())
            ->assertViewHas('categories', fn (array $categories): bool => count($categories) === count(ProjectCategory::cases()));
    });

    // Expected: the team list is sorted by name and each employee's profile is already loaded for the designation column.
    it('lists the possible team members alphabetically with their profiles', function () {
        $administrator = User::factory()->admin()->create();
        User::factory()->managedBy($administrator)->create(['name' => 'Zara Khan']);
        User::factory()->managedBy($administrator)->create(['name' => 'Arif Hossain']);

        $this->actingAs($administrator)->get(route('admin.projects.create'))
            ->assertViewHas('employees', fn ($employees): bool => $employees->pluck('name')->all() === ['Arif Hossain', 'Zara Khan']
                && $employees->every(fn (User $employee): bool => $employee->relationLoaded('employeeProfile')));
    });
});
