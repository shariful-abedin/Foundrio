<?php

/*
 * Tests for App\Http\Controllers\Admin\AdministratorStatusController: activating
 * and deactivating administrator accounts.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/AdministratorStatusControllerTest.php
 */

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('AdministratorStatusController::__invoke', function () {
    // Expected: reactivating a deactivated administrator saves is_active = true, logs AdminActivated and says "The account is active."
    it('reactivates a deactivated administrator', function () {
        $administrator = User::factory()->admin()->inactive()->create();

        $this->actingAs(User::factory()->superAdmin()->create())->patch(route('admin.admins.status', $administrator), ['is_active' => '1'])
            ->assertRedirect(route('admin.admins.show', $administrator))
            ->assertSessionHas('status', 'The account is active.');

        expect($administrator->fresh()->is_active)->toBeTrue()
            ->and(ActivityLog::where('event', AuditEvent::AdminActivated)->count())->toBe(1);
    });

    // Expected: deactivating an already deactivated account writes no second audit entry.
    it('writes no audit entry when the status does not change', function () {
        $administrator = User::factory()->admin()->inactive()->create();

        $this->actingAs(User::factory()->superAdmin()->create())->patch(route('admin.admins.status', $administrator), ['is_active' => '0'])
            ->assertSessionHas('status', "The account is deactivated. {$administrator->name} can no longer sign in.");

        expect(ActivityLog::count())->toBe(0);
    });

    // Expected: another administrator gets 403 and the account stays active.
    it('refuses another administrator', function () {
        $administrator = User::factory()->admin()->create();

        $this->actingAs(User::factory()->admin()->create())->patch(route('admin.admins.status', $administrator), ['is_active' => '0'])
            ->assertForbidden();

        expect($administrator->fresh()->is_active)->toBeTrue();
    });
});
