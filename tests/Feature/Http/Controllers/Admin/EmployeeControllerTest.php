<?php

use App\Enums\AuditEvent;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * @return array<string, string>
 */
function newEmployeeInput(array $overrides = []): array
{
    return [
        'name' => 'Rafiq Hasan',
        'email' => 'Rafiq@Example.com',
        'password' => 'Temp0rary!Pass#',
        'password_confirmation' => 'Temp0rary!Pass#',
        'designation' => 'Site Engineer',
        'department' => 'construction',
        'phone' => '+880 1711-000000',
        'joined_on' => '2026-01-15',
        ...$overrides,
    ];
}

describe('index', function () {
    it('lists only the employees an administrator manages, with their task figures', function () {
        $administrator = User::factory()->admin()->create();
        $mine = User::factory()->managedBy($administrator)->create(['name' => 'My Employee']);
        User::factory()->managedBy(User::factory()->admin()->create())->create(['name' => 'Someone Else']);
        Task::factory()->count(2)->assignedTo($mine)->create();
        Task::factory()->overdue()->assignedTo($mine)->create();

        $response = $this->actingAs($administrator)->get(route('admin.employees.index'));

        $response->assertOk();
        $response->assertSeeText('My Employee');
        $response->assertDontSeeText('Someone Else');
        $response->assertSeeTextInOrder(['My Employee', '3', '0', '3', '1', 'Active']);
    });

    it('lists every employee for a super administrator and filters by managing administrator', function () {
        $tanvir = User::factory()->admin()->create(['name' => 'Tanvir']);
        User::factory()->managedBy($tanvir)->create(['name' => 'Managed By Tanvir']);
        User::factory()->managedBy(User::factory()->admin()->create())->create(['name' => 'Managed By Other']);
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->get(route('admin.employees.index'))
            ->assertSeeText('Managed By Tanvir')->assertSeeText('Managed By Other');

        $this->actingAs($superAdmin)->get(route('admin.employees.index', ['manager' => $tanvir->id]))
            ->assertSeeText('Managed By Tanvir')->assertDontSeeText('Managed By Other');
    });

    it('searches by name, email and staff code', function (Closure $searchTerm) {
        $superAdmin = User::factory()->superAdmin()->create();
        $employee = User::factory()->managedBy(null)->create(['name' => 'Sadia Islam', 'email' => 'sadia.islam@example.com']);
        User::factory()->managedBy(null)->create(['name' => 'Imran Chowdhury', 'email' => 'imran@example.com']);

        $response = $this->actingAs($superAdmin)->get(route('admin.employees.index', ['search' => $searchTerm($employee)]));

        $response->assertSeeText('Sadia Islam')->assertDontSeeText('Imran Chowdhury');
    })->with([
        'part of the name' => [fn (User $employee): string => 'Sadia'],
        'part of the email' => [fn (User $employee): string => 'sadia.islam@'],
        'staff code' => [fn (User $employee): string => $employee->employeeProfile->employee_code],
    ]);

    it('filters by account status', function () {
        $administrator = User::factory()->admin()->create();
        User::factory()->managedBy($administrator)->create(['name' => 'Working Employee']);
        User::factory()->managedBy($administrator)->inactive()->create(['name' => 'Former Employee']);

        $this->actingAs($administrator)->get(route('admin.employees.index', ['status' => 'inactive']))
            ->assertSeeText('Former Employee')->assertDontSeeText('Working Employee');
    });

    it('shows each employee\'s phone and designation with edit and deactivate actions', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $employee->employeeProfile->update(['phone' => '+880 1711-222333', 'designation' => 'Quantity Surveyor']);

        $response = $this->actingAs($administrator)->get(route('admin.employees.index'));

        $response->assertSeeTextInOrder([$employee->name, $employee->email, '+880 1711-222333', 'Quantity Surveyor', 'Active']);
        $response->assertSee('href="'.route('admin.employees.edit', $employee).'"', escape: false);
        $response->assertSee('action="'.route('admin.employees.status', $employee).'"', escape: false);
        $response->assertSee('<input type="hidden" name="is_active" value="0">', escape: false);
    });
});

describe('store', function () {
    it('lets an administrator create an employee they manage, with a temporary password', function () {
        $administrator = User::factory()->admin()->create();

        $response = $this->actingAs($administrator)->post(route('admin.employees.store'), newEmployeeInput());

        $employee = User::query()->where('email', 'rafiq@example.com')->sole();
        $response->assertRedirect(route('admin.employees.show', $employee));
        expect($employee->role)->toBe(UserRole::Employee)
            ->and($employee->is_active)->toBeTrue()
            ->and($employee->mustChangePassword())->toBeTrue()
            ->and(Hash::check('Temp0rary!Pass#', $employee->password))->toBeTrue()
            ->and($employee->employeeProfile)
            ->managed_by->toBe($administrator->id)
            ->employee_code->toBe(EmployeeProfile::codeFor($employee))
            ->designation->toBe('Site Engineer');
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::EmployeeCreated->value, 'user_id' => $administrator->id]);
    });

    it('lets a super administrator choose the managing administrator', function () {
        $administrator = User::factory()->admin()->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('admin.employees.store'), newEmployeeInput(['manager_id' => $administrator->id]))
            ->assertSessionHasNoErrors();

        expect(User::query()->where('email', 'rafiq@example.com')->sole()->employeeProfile->managed_by)->toBe($administrator->id);
    });

    it('refuses an administrator who tries to hand the employee to another administrator', function () {
        $administrator = User::factory()->admin()->create();

        $response = $this->actingAs($administrator)->post(route('admin.employees.store'), newEmployeeInput(['manager_id' => User::factory()->admin()->create()->id]));

        $response->assertSessionHasErrors(['manager_id' => 'Employees you create are always managed by you.']);
        $this->assertDatabaseMissing('users', ['email' => 'rafiq@example.com']);
    });

    it('ignores a role sent with the form and always creates an employee', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.employees.store'), newEmployeeInput(['role' => 'super_admin', 'is_active' => '0']));

        expect(User::query()->where('email', 'rafiq@example.com')->sole())
            ->role->toBe(UserRole::Employee)
            ->is_active->toBeTrue();
    });

    it('validates the account details', function (array $input, array $errors) {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->actingAs(User::factory()->admin()->create())->post(route('admin.employees.store'), newEmployeeInput($input));

        $response->assertSessionHasErrors($errors);
    })->with([
        'missing name' => [['name' => ''], ['name']],
        'email already used' => [['email' => 'TAKEN@example.com'], ['email' => 'An account with this email address already exists.']],
        'weak password' => [['password' => 'short', 'password_confirmation' => 'short'], ['password']],
        'unconfirmed password' => [['password_confirmation' => 'Different!Pass1'], ['password']],
        'unknown department' => [['department' => 'finance'], ['department']],
        'future joining date' => [['joined_on' => now()->addYear()->toDateString()], ['joined_on']],
    ]);
});

describe('show', function () {
    it('shows an employee profile with their task performance', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        Task::factory()->assignedTo($employee)->create(['title' => 'Draw the site plan']);
        Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create();

        $response = $this->actingAs($administrator)->get(route('admin.employees.show', $employee));

        $response->assertOk();
        $response->assertSeeTextInOrder(['Assigned tasks', '2', 'Completed', '1', '50% completion rate']);
        $response->assertSeeText('Draw the site plan');
        $response->assertSee('href="'.route('admin.employees.edit', $employee).'"', escape: false);
        $response->assertSeeText('Deactivate account');
        $response->assertDontSeeText('Delete employee');
    });

    it('reports another administrator\'s employee as not found', function () {
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.employees.show', $employee))->assertNotFound();
    });
});

describe('update', function () {
    it('lets a super administrator edit an employee and reassign them', function () {
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create();
        $newManager = User::factory()->admin()->create();

        $response = $this->actingAs(User::factory()->superAdmin()->create())->put(route('admin.employees.update', $employee), [
            'name' => 'Renamed Employee',
            'email' => $employee->email,
            'designation' => 'Principal Architect',
            'department' => 'architecture',
            'manager_id' => $newManager->id,
        ]);

        $response->assertRedirect(route('admin.employees.show', $employee));
        expect($employee->fresh())->name->toBe('Renamed Employee')
            ->and($employee->employeeProfile->fresh())->designation->toBe('Principal Architect')->managed_by->toBe($newManager->id);
    });

    it('lets an administrator edit an employee they manage, keeping the password and the manager', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $passwordHash = $employee->password;

        $this->actingAs($administrator)->get(route('admin.employees.edit', $employee))
            ->assertOk()
            ->assertDontSee('name="password"', escape: false);

        $response = $this->actingAs($administrator)->put(route('admin.employees.update', $employee), newEmployeeInput([
            'email' => 'Renamed@Example.com',
            'password' => 'Ignored!Passw0rd',
            'password_confirmation' => 'Ignored!Passw0rd',
        ]));

        $response->assertRedirect(route('admin.employees.show', $employee));
        $response->assertSessionHas('status', 'Employee details saved.');
        expect($employee->fresh())
            ->name->toBe('Rafiq Hasan')
            ->email->toBe('renamed@example.com')
            ->password->toBe($passwordHash)
            ->and($employee->employeeProfile->fresh())
            ->phone->toBe('+880 1711-000000')
            ->designation->toBe('Site Engineer')
            ->managed_by->toBe($administrator->id);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::EmployeeUpdated->value, 'user_id' => $administrator->id, 'subject_id' => $employee->id]);
    });

    it('refuses an administrator who tries to hand the employee to another administrator when editing', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $response = $this->actingAs($administrator)->put(route('admin.employees.update', $employee), newEmployeeInput(['manager_id' => User::factory()->admin()->create()->id]));

        $response->assertSessionHasErrors(['manager_id' => 'Employees you create are always managed by you.']);
        expect($employee->employeeProfile->fresh()->managed_by)->toBe($administrator->id);
    });

    it('rejects an email address another account already uses', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($administrator)->put(route('admin.employees.update', $employee), newEmployeeInput(['email' => 'Taken@example.com']))
            ->assertSessionHasErrors(['email' => 'An account with this email address already exists.']);

        expect($employee->fresh()->email)->not->toBe('taken@example.com');
    });

    it('reports another administrator\'s employee as not found to the edit, update and status actions', function () {
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create(['name' => 'Not Mine']);
        $administrator = User::factory()->admin()->create();

        $this->actingAs($administrator)->get(route('admin.employees.edit', $employee))->assertNotFound();
        $this->actingAs($administrator)->put(route('admin.employees.update', $employee), newEmployeeInput())->assertNotFound();
        $this->actingAs($administrator)->patch(route('admin.employees.status', $employee), ['is_active' => '0'])->assertNotFound();

        expect($employee->fresh())->name->toBe('Not Mine')->is_active->toBeTrue();
    });
});

describe('status and deletion', function () {
    it('deactivates an employee, who is then signed out on their next request', function () {
        $employee = User::factory()->managedBy(null)->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->patch(route('admin.employees.status', $employee), ['is_active' => '0'])
            ->assertRedirect(route('admin.employees.show', $employee));

        expect($employee->fresh()->is_active)->toBeFalse();
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::EmployeeDeactivated->value, 'subject_id' => $employee->id]);

        $this->actingAs($employee->fresh())->get(route('employee.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    });

    it('lets an administrator deactivate and reactivate their employee from the list, keeping its filters', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create(['email' => 'rafiq@example.com', 'password' => 'Str0ng!Passw0rd#']);
        $filteredList = route('admin.employees.index', ['search' => 'rafiq']);

        $this->actingAs($administrator)->from($filteredList)
            ->patch(route('admin.employees.status', $employee), ['is_active' => '0'])
            ->assertRedirect($filteredList)
            ->assertSessionHas('status', "The account is deactivated. {$employee->name} can no longer sign in.");
        expect($employee->fresh()->is_active)->toBeFalse()
            ->and($employee->fresh()->trashed())->toBeFalse();

        auth()->logout();
        $this->post(route('admin.login.store'), ['email' => 'rafiq@example.com', 'password' => 'Str0ng!Passw0rd#'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($administrator)->from($filteredList)
            ->patch(route('admin.employees.status', $employee), ['is_active' => '1'])
            ->assertRedirect($filteredList);
        expect($employee->fresh()->is_active)->toBeTrue();
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::EmployeeActivated->value, 'user_id' => $administrator->id, 'subject_id' => $employee->id]);
    });

    it('returns to the profile, not to an outside address, after a status change', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $this->actingAs($administrator)->from('https://evil.example/admin/employees')
            ->patch(route('admin.employees.status', $employee), ['is_active' => '0'])
            ->assertRedirect(route('admin.employees.show', $employee));
    });

    it('deletes an employee only once the deletion is confirmed', function () {
        $employee = User::factory()->managedBy(null)->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->delete(route('admin.employees.destroy', $employee))
            ->assertSessionHasErrors(['confirm_deletion' => 'Tick the box to confirm that you want to delete this employee.']);
        expect($employee->fresh()->trashed())->toBeFalse();

        $this->actingAs($superAdmin)->delete(route('admin.employees.destroy', $employee), ['confirm_deletion' => '1'])
            ->assertRedirect(route('admin.employees.index'));
        expect($employee->fresh()->trashed())->toBeTrue();
    });
});

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php --filter="EmployeeController::"
 */
describe('EmployeeController::create', function () {
    // Expected: 200 OK, an empty manager list and a non-empty department list.
    it('shows an administrator the new employee form without a manager choice, since they become the manager', function () {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.employees.create'))
            ->assertOk()
            ->assertViewIs('admin.employees.create')
            ->assertViewHas('managers', [])
            ->assertViewHas('departments', fn (array $departments): bool => $departments !== []);
    });

    // Expected: the manager list holds only the active admin, not the deactivated one.
    it('lets the super administrator choose among the active administrators only', function () {
        $active = User::factory()->admin()->create(['name' => 'Rajin Ahmed']);
        User::factory()->admin()->inactive()->create(['name' => 'Former Admin']);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.employees.create'))
            ->assertOk()
            ->assertViewHas('managers', [$active->id => 'Rajin Ahmed']);
    });

    // Expected: the request is refused with HTTP 403 Forbidden.
    it('refuses employees', function () {
        $this->actingAs(User::factory()->employee()->create())->get(route('admin.employees.create'))->assertForbidden();
    });

    // Expected: both panels show designation as a dropdown grouped by department, not a text box.
    it('offers the designation as a dropdown grouped by department', function (string $role, string $routeName) {
        $this->actingAs(User::factory()->{$role}()->create())->get(route($routeName))
            ->assertOk()
            ->assertSee('<select', false)
            ->assertSee('name="designation"', false)
            ->assertSee('<optgroup label="Construction">', false)
            ->assertSee('<option value="Site Engineer"', false)
            ->assertDontSee('placeholder="e.g. Site Engineer"', false);
    })->with([
        'admin panel' => ['admin', 'admin.employees.create'],
        'super admin panel' => ['superAdmin', 'super-admin.employees.create'],
    ]);

    // Expected: editing an employee with an unlisted title keeps that title selected.
    it('keeps an unlisted designation selected when editing', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $employee->employeeProfile->update(['designation' => 'draftsman']);

        $this->actingAs($administrator)->get(route('admin.employees.edit', $employee))
            ->assertOk()
            ->assertSeeInOrder(['<optgroup label="Current designation">', '<option value="draftsman" selected'], false);
    });
});
