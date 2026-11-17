<?php

/*
 * Tests for App\Policies\ActivityLogPolicy: who may read the audit (activity) log.
 *
 * Run: php artisan test tests/Feature/Policies/ActivityLogPolicyTest.php
 */

use App\Models\User;
use App\Policies\ActivityLogPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ActivityLogPolicy::viewAny', function () {
    // Expected: true for a super admin.
    it('lets a super administrator read the activity log', function () {
        expect((new ActivityLogPolicy)->viewAny(User::factory()->superAdmin()->make()))->toBeTrue();
    });

    // Expected: false for admins and employees.
    it('keeps the activity log from administrators and employees', function (string $role) {
        expect((new ActivityLogPolicy)->viewAny(User::factory()->{$role}()->make()))->toBeFalse();
    })->with(['admin', 'employee']);

    // Expected: the activity log page answers 403 Forbidden to an admin and 200 OK to a
    // super admin.
    it('is the rule the activity log page enforces', function () {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.activity.index'))->assertForbidden();
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.activity.index'))->assertOk();
    });
});
