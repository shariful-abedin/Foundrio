<?php

/*
 * Tests for App\Http\Controllers\Admin\DesignationController: managing the
 * job titles offered in the employee form.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/DesignationControllerTest.php
 */

use App\Enums\AuditEvent;
use App\Enums\Department;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Designation;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('access', function () {
    // Expected: both administrator roles can open the list; the sidebar links to it.
    it('lets administrators and super administrators manage designations', function (string $role) {
        $this->actingAs(User::factory()->{$role}()->create())->get(route('admin.designations.index'))
            ->assertOk()
            ->assertSee('href="'.route('admin.designations.index').'"', false);
    })->with(['admin', 'superAdmin']);

    // Expected: employees are refused.
    it('refuses employees', function () {
        $this->actingAs(User::factory()->employee()->create())->get(route('admin.designations.index'))->assertForbidden();
    });

    // Expected: with "Manage designations" revoked, an administrator is refused and loses the link.
    it('refuses an administrator once the Super Admin revokes the permission', function () {
        RolePermission::create(['role' => UserRole::Admin, 'permission' => Permission::DesignationsManage, 'is_granted' => false]);
        $administrator = User::factory()->admin()->create();

        $this->actingAs($administrator)->get(route('admin.designations.index'))->assertForbidden();
        $this->actingAs($administrator)->post(route('admin.designations.store'), ['name' => 'Foreman', 'department' => 'construction'])->assertForbidden();
        $this->actingAs($administrator)->get(route('admin.dashboard'))->assertDontSee(route('admin.designations.index'));
    });
});

describe('index', function () {
    // Expected: titles under department headings, with how many employees hold each.
    it('lists the designations by department with their employee counts', function () {
        User::factory()->managedBy(null)->count(2)->create()->each(fn (User $employee) => $employee->employeeProfile->update(['designation' => 'Surveyor']));

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.designations.index'))
            ->assertOk()
            ->assertSeeTextInOrder(['Architecture', 'Principal Architect', 'Civil Engineering', 'Surveyor', '2', 'Construction', 'Site Engineer']);
    });

    // Expected: searching narrows the list.
    it('searches by title', function () {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.designations.index', ['search' => 'Survey']))
            ->assertOk()
            ->assertSeeText('Quantity Surveyor')
            ->assertDontSeeText('Site Engineer');
    });
});

describe('store', function () {
    // Expected: the title is added, tidied, logged and offered in the employee form.
    it('adds a designation and offers it when adding an employee', function () {
        $administrator = User::factory()->admin()->create();

        $this->actingAs($administrator)->post(route('admin.designations.store'), ['name' => '  BIM   Coordinator ', 'department' => 'mep'])
            ->assertRedirect(route('admin.designations.index'));

        expect(Designation::query()->where('name', 'BIM Coordinator')->value('department'))->toBe(Department::Mep);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::DesignationCreated->value, 'user_id' => $administrator->id]);
        $this->actingAs($administrator)->get(route('admin.employees.create'))->assertSee('<option value="BIM Coordinator"', false);
    });

    // Expected: duplicates, missing fields and unknown departments are refused.
    it('refuses a duplicate title or an unknown department', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.designations.store'), ['name' => 'Site Engineer', 'department' => 'sales'])
            ->assertSessionHasErrors(['name' => 'This designation already exists.', 'department']);
    });
});

describe('update', function () {
    // Expected: renaming gives every holder the new title, in one step, and is logged.
    it('renames a designation and the employees who hold it', function () {
        $administrator = User::factory()->admin()->create();
        $holder = User::factory()->managedBy($administrator)->create();
        $holder->employeeProfile->update(['designation' => 'Surveyor']);
        $surveyor = Designation::query()->where('name', 'Surveyor')->firstOrFail();

        $this->actingAs($administrator)->put(route('admin.designations.update', $surveyor), ['name' => 'Land Surveyor', 'department' => 'civil_engineering'])
            ->assertRedirect(route('admin.designations.index'))
            ->assertSessionHas('status', 'Designation saved. 1 employee now has the new title.');

        expect($holder->employeeProfile->fresh()->designation)->toBe('Land Surveyor')
            ->and($surveyor->fresh()->name)->toBe('Land Surveyor');
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::DesignationUpdated->value, 'subject_id' => $surveyor->id]);
    });

    // Expected: a designation may keep its own name while moving department.
    it('keeps its own name when only the department changes', function () {
        $surveyor = Designation::query()->where('name', 'Surveyor')->firstOrFail();

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.designations.update', $surveyor), ['name' => 'Surveyor', 'department' => 'construction'])
            ->assertSessionHasNoErrors();

        expect($surveyor->fresh()->department)->toBe(Department::Construction);
    });

    // Expected: it cannot be renamed to another designation's title.
    it('refuses a title another designation already has', function () {
        $surveyor = Designation::query()->where('name', 'Surveyor')->firstOrFail();

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.designations.update', $surveyor), ['name' => 'Architect', 'department' => 'civil_engineering'])
            ->assertSessionHasErrors(['name' => 'This designation already exists.']);
    });
});

describe('Super Admin panel', function () {
    // Expected: the Super Admin panel lists the same designations, linked from its sidebar.
    it('lists the designations in the Super Admin panel', function () {
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('super-admin.designations.index'))
            ->assertOk()
            ->assertSee('href="'.route('super-admin.designations.index').'"', false)
            ->assertSeeTextInOrder(['Construction', 'Site Engineer']);
    });

    // Expected: adding, renaming and deleting there change the shared list and stay in the panel.
    it('adds, renames and deletes designations from the Super Admin panel', function () {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->post(route('super-admin.designations.store'), ['name' => 'Foreman', 'department' => 'construction'])
            ->assertRedirect(route('super-admin.designations.index'));
        $foreman = Designation::query()->where('name', 'Foreman')->firstOrFail();

        $this->actingAs($superAdmin)->put(route('super-admin.designations.update', $foreman), ['name' => 'Site Foreman', 'department' => 'construction'])
            ->assertRedirect(route('super-admin.designations.index'));
        expect($foreman->fresh()->name)->toBe('Site Foreman');

        $this->actingAs($superAdmin)->delete(route('super-admin.designations.destroy', $foreman), ['confirm_deletion' => '1'])
            ->assertRedirect(route('super-admin.designations.index'));
        $this->assertModelMissing($foreman);
    });

    // Expected: the edit page there also explains why a designation in use cannot be deleted.
    it('explains why a designation in use cannot be deleted', function () {
        User::factory()->managedBy(null)->create()->employeeProfile->update(['designation' => 'Surveyor']);
        $surveyor = Designation::query()->where('name', 'Surveyor')->firstOrFail();

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('super-admin.designations.edit', $surveyor))
            ->assertOk()
            ->assertSeeText('1 employee still holds this designation.')
            ->assertDontSee('name="confirm_deletion"', false);
    });

    // Expected: administrators cannot open the Super Admin panel's page.
    it('keeps administrators out of the Super Admin panel', function () {
        $this->actingAs(User::factory()->admin()->create())->get(route('super-admin.designations.index'))->assertForbidden();
    });
});

describe('destroy', function () {
    // Expected: an unused designation is deleted after confirmation, and logged.
    it('deletes a designation nobody holds', function () {
        $administrator = User::factory()->admin()->create();
        $designation = Designation::factory()->create();

        $this->actingAs($administrator)->delete(route('admin.designations.destroy', $designation), ['confirm_deletion' => '1'])
            ->assertRedirect(route('admin.designations.index'));

        $this->assertModelMissing($designation);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::DesignationDeleted->value, 'user_id' => $administrator->id]);
    });

    // Expected: without the confirmation box, nothing is deleted.
    it('needs the confirmation box', function () {
        $designation = Designation::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.designations.destroy', $designation))
            ->assertSessionHasErrors('confirm_deletion');

        $this->assertModelExists($designation);
    });

    // Expected: a designation someone holds cannot be deleted, and the edit page says why.
    it('refuses to delete a designation employees still hold', function () {
        $administrator = User::factory()->admin()->create();
        User::factory()->managedBy($administrator)->create()->employeeProfile->update(['designation' => 'Surveyor']);
        $surveyor = Designation::query()->where('name', 'Surveyor')->firstOrFail();

        $this->actingAs($administrator)->delete(route('admin.designations.destroy', $surveyor), ['confirm_deletion' => '1'])
            ->assertSessionHasErrors(['designation' => '1 employee still holds this designation. Give them another one first.']);

        $this->assertModelExists($surveyor);
        $this->actingAs($administrator)->get(route('admin.designations.edit', $surveyor))
            ->assertSeeText('1 employee still holds this designation.')
            ->assertDontSee('name="confirm_deletion"', false);
    });
});
