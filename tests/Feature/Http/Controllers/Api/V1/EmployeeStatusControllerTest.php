<?php

use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deactivates an employee without deleting them, blocks their sign-in, and reactivates them', function () {
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create(['email' => 'rafiq@example.com', 'password' => 'Str0ng!Passw0rd#']);

    $this->actingAs($administrator)->patchJson(route('api.v1.employees.status', $employee), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);
    expect($employee->fresh())->is_active->toBeFalse()->trashed()->toBeFalse();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::EmployeeDeactivated->value, 'subject_id' => $employee->id]);

    auth()->logout();
    $this->post(route('admin.login.store'), ['email' => 'rafiq@example.com', 'password' => 'Str0ng!Passw0rd#'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($administrator)->patchJson(route('api.v1.employees.status', $employee), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    auth()->logout();
    $this->post(route('admin.login.store'), ['email' => 'rafiq@example.com', 'password' => 'Str0ng!Passw0rd#'])->assertRedirect(route('employee.dashboard'));
});

it('requires a true or false status', function (array $input) {
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create();

    $this->actingAs($administrator)->patchJson(route('api.v1.employees.status', $employee), $input)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['is_active']);
    expect($employee->fresh()->is_active)->toBeTrue();
})->with([
    'missing' => [[]],
    'not a boolean' => [['is_active' => 'maybe']],
]);

it('reports another administrator\'s employee as not found and leaves them active', function () {
    $employee = User::factory()->managedBy(User::factory()->admin()->create())->create();

    $this->actingAs(User::factory()->admin()->create())->patchJson(route('api.v1.employees.status', $employee), ['is_active' => false])
        ->assertNotFound()
        ->assertExactJson(['message' => 'Not found.']);

    expect($employee->fresh()->is_active)->toBeTrue();
});
