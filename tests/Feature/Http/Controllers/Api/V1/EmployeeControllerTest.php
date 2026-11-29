<?php

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function apiEmployeeInput(array $overrides = []): array
{
    return [
        'name' => 'Rafiq Hasan',
        'email' => 'Rafiq@Example.com',
        'password' => 'Temp0rary!Pass#',
        'password_confirmation' => 'Temp0rary!Pass#',
        'designation' => 'Site Engineer',
        'department' => 'construction',
        'phone' => '+880 1711-000000',
        ...$overrides,
    ];
}

describe('store', function () {
    it('creates an employee with a temporary password and returns it without any secret', function () {
        $administrator = User::factory()->admin()->create();

        $response = $this->actingAs($administrator)->postJson(route('api.v1.employees.store'), apiEmployeeInput());

        $employee = User::query()->where('email', 'rafiq@example.com')->sole();
        $response->assertCreated()
            ->assertJsonPath('data.id', $employee->id)
            ->assertJsonPath('data.name', 'Rafiq Hasan')
            ->assertJsonPath('data.email', 'rafiq@example.com')
            ->assertJsonPath('data.phone', '+880 1711-000000')
            ->assertJsonPath('data.designation', 'Site Engineer')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.must_change_password', true)
            ->assertJsonPath('data.manager.id', $administrator->id)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
        expect($response->getContent())->not->toContain('Temp0rary!Pass#')->not->toContain($employee->password)
            ->and($employee->role)->toBe(UserRole::Employee)
            ->and(Hash::check('Temp0rary!Pass#', $employee->password))->toBeTrue();
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::EmployeeCreated->value, 'user_id' => $administrator->id]);
    });

    it('answers in JSON even when the client does not ask for it', function () {
        $response = $this->actingAs(User::factory()->admin()->create())->post(route('api.v1.employees.store'), []);

        $response->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonValidationErrors(['name', 'email', 'password', 'designation', 'department']);
    });

    it('validates the employee details', function (array $input, array $errors) {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->actingAs(User::factory()->admin()->create())->postJson(route('api.v1.employees.store'), apiEmployeeInput($input));

        $response->assertUnprocessable()->assertJsonValidationErrors($errors);
        $this->assertDatabaseMissing('users', ['email' => 'rafiq@example.com']);
    })->with([
        'missing name' => [['name' => ''], ['name']],
        'malformed email' => [['email' => 'not-an-email'], ['email']],
        'email already used' => [['email' => 'TAKEN@example.com'], ['email' => 'An account with this email address already exists.']],
        'weak password' => [['password' => 'short', 'password_confirmation' => 'short'], ['password']],
        'unconfirmed password' => [['password_confirmation' => 'Different!Pass1'], ['password']],
        'missing designation' => [['designation' => ''], ['designation']],
        'phone with letters' => [['phone' => 'call me'], ['phone' => 'Use only digits, spaces and the characters + ( ) -.']],
        'another manager chosen by an administrator' => [['manager_id' => 1], ['manager_id' => 'Employees you create are always managed by you.']],
    ]);
});

describe('show', function () {
    it('returns an employee the administrator manages', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $this->actingAs($administrator)->getJson(route('api.v1.employees.show', $employee))
            ->assertOk()
            ->assertJsonPath('data.id', $employee->id)
            ->assertJsonPath('data.employee_code', $employee->employeeProfile->employee_code);
    });

    it('reports missing employees and other accounts as not found, without naming the model', function (Closure $target) {
        $administrator = User::factory()->admin()->create();

        $this->actingAs($administrator)->getJson('/api/v1/employees/'.$target($administrator))
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);
    })->with([
        'another administrator\'s employee' => [fn (User $administrator): int => User::factory()->managedBy(User::factory()->admin()->create())->create()->id],
        'an administrator account' => [fn (User $administrator): int => $administrator->id],
        'an id that does not exist' => [fn (User $administrator): int => 99999],
    ]);
});

describe('update', function () {
    it('updates an employee without touching the password or the manager', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $passwordHash = $employee->password;

        $response = $this->actingAs($administrator)->putJson(route('api.v1.employees.update', $employee), apiEmployeeInput([
            'email' => 'Renamed@Example.com',
            'designation' => 'Construction Manager',
            'password' => 'Ignored!Passw0rd',
            'password_confirmation' => 'Ignored!Passw0rd',
        ]));

        $response->assertOk()
            ->assertJsonPath('data.email', 'renamed@example.com')
            ->assertJsonPath('data.designation', 'Construction Manager')
            ->assertJsonPath('data.manager.id', $administrator->id);
        expect($employee->fresh()->password)->toBe($passwordHash);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::EmployeeUpdated->value, 'subject_id' => $employee->id]);
    });

    it('rejects an email address another account already uses', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($administrator)->putJson(route('api.v1.employees.update', $employee), apiEmployeeInput(['email' => 'taken@example.com']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'An account with this email address already exists.']);
    });

    it('reports another administrator\'s employee as not found and leaves it unchanged', function () {
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create(['name' => 'Not Mine']);

        $this->actingAs(User::factory()->admin()->create())->putJson(route('api.v1.employees.update', $employee), apiEmployeeInput())
            ->assertNotFound();

        expect($employee->fresh()->name)->toBe('Not Mine');
    });
});
