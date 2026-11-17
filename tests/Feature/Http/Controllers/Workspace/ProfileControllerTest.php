<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows each staff member their own profile', function (Closure $user) {
    // Re-read so every column is loaded, as it is for a signed-in user.
    $user = $user()->fresh();

    $response = $this->actingAs($user)->get(route('workspace.profile.show'));

    $response->assertOk();
    $response->assertSeeText($user->email);
    $response->assertSeeText($user->role->label());
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create()],
    'administrator' => [fn () => User::factory()->admin()->create()],
    'employee' => [fn () => User::factory()->managedBy(null)->create()],
]);

it('updates the employee\'s name and contact details but nothing an administrator manages', function () {
    $employee = User::factory()->managedBy(null)->create();
    $designation = $employee->employeeProfile->designation;

    $response = $this->actingAs($employee)->put(route('workspace.profile.update'), [
        'name' => 'New Name',
        'phone' => '+880 1999-111111',
        'bio' => 'Structural detailing.',
        'email' => 'hijack@example.com',
        'role' => 'super_admin',
        'designation' => 'CEO',
        'managed_by' => 1,
    ]);

    $response->assertRedirect(route('workspace.profile.show'));
    $employee->refresh();
    expect($employee)
        ->name->toBe('New Name')
        ->email->not->toBe('hijack@example.com')
        ->role->toBe(UserRole::Employee)
        ->and($employee->employeeProfile)
        ->phone->toBe('+880 1999-111111')
        ->bio->toBe('Structural detailing.')
        ->designation->toBe($designation)
        ->managed_by->toBeNull();
});

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Http/Controllers/Workspace/ProfileControllerTest.php --filter="ProfileController::"
 */
describe('ProfileController::show', function () {
    // Expected: 200 OK showing the staff code and "Rajin Ahmed".
    it('shows an employee their staff code and the administrator who manages them', function () {
        $administrator = User::factory()->admin()->create(['name' => 'Rajin Ahmed']);
        $employee = User::factory()->managedBy($administrator)->create();

        $this->actingAs($employee->fresh())->get(route('workspace.profile.show'))
            ->assertOk()
            ->assertViewHas('user', fn (User $shown): bool => $shown->is($employee) && $shown->employeeProfile->relationLoaded('manager'))
            ->assertSeeText($employee->employeeProfile->employee_code)
            ->assertSeeText('Rajin Ahmed');
    });

    // Expected: redirect to /admin/login.
    it('sends a guest to the staff sign-in page', function () {
        $this->get(route('workspace.profile.show'))->assertRedirect(route('admin.login'));
    });
});
