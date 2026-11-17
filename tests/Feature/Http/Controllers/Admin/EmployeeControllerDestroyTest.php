<?php

/*
 * Tests for App\Http\Controllers\Admin\EmployeeController::destroy: deleting an
 * employee account (a soft delete that keeps their tasks and history).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerDestroyTest.php
 */

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('EmployeeController::destroy', function () {
    // Expected: the employee is soft-deleted, their task stays, the deletion is audited with their email,
    // and they can no longer sign in.
    it('deletes the account but keeps the employee\'s work and history', function () {
        $employee = User::factory()->managedBy(null)->create(['name' => 'Arif Hossain']);
        $task = Task::factory()->assignedTo($employee)->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->delete(route('admin.employees.destroy', $employee), ['confirm_deletion' => '1'])
            ->assertSessionHas('status', 'Arif Hossain’s account was deleted.');
        auth()->logout();

        expect(User::withTrashed()->find($employee->id)->trashed())->toBeTrue()
            ->and($task->fresh())->not->toBeNull()
            ->and(ActivityLog::where('event', AuditEvent::EmployeeDeleted)->sole()->properties)->toBe(['email' => $employee->email]);

        $this->post(route('admin.login.store'), ['email' => $employee->email, 'password' => 'password']);
        $this->assertGuest();
    });

    // Expected: the employee's own manager gets 403 and the account stays.
    it('refuses the managing administrator', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $this->actingAs($administrator)->delete(route('admin.employees.destroy', $employee), ['confirm_deletion' => '1'])
            ->assertForbidden();

        expect($employee->fresh()->trashed())->toBeFalse();
    });
});
