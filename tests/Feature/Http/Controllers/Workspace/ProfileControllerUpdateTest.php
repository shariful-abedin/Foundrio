<?php

/*
 * Tests for App\Http\Controllers\Workspace\ProfileController::update: staff
 * saving their own profile.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Workspace/ProfileControllerUpdateTest.php
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ProfileController::update', function () {
    // Expected: an administrator, who has no staff profile, can still change their name; the page says "Your profile has been saved."
    it('lets an administrator without a staff profile change their name', function () {
        $administrator = User::factory()->admin()->create();

        $this->actingAs($administrator)->put(route('workspace.profile.update'), ['name' => 'Rajin Ahmed', 'phone' => '+880 1711-000000'])
            ->assertRedirect(route('workspace.profile.show'))
            ->assertSessionHas('status', 'Your profile has been saved.');

        expect($administrator->fresh()->name)->toBe('Rajin Ahmed')
            ->and($administrator->fresh()->employeeProfile)->toBeNull();
    });

    // Expected: an invalid phone number stops the whole save, so the name is not changed either.
    it('saves nothing when part of the form is invalid', function () {
        $employee = User::factory()->managedBy(null)->create(['name' => 'Arif Hossain']);

        $this->actingAs($employee)->put(route('workspace.profile.update'), ['name' => 'Changed Name', 'phone' => 'not a phone'])
            ->assertSessionHasErrors('phone');

        expect($employee->fresh()->name)->toBe('Arif Hossain');
    });
});
