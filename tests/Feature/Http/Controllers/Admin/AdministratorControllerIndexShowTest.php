<?php

/*
 * Tests for App\Http\Controllers\Admin\AdministratorController::index and ::show: the
 * super administrator's list of administrators and the page for one administrator
 * (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/AdministratorControllerIndexShowTest.php
 */

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('AdministratorController::index', function () {
    // Expected: searching by part of the name ("tanvir") or of the email ("@tanvir-mail")
    // lists only Tanvir Ahmed, and the page keeps the search term.
    it('searches administrators by name or email', function () {
        User::factory()->admin()->create(['name' => 'Tanvir Ahmed', 'email' => 'boss@tanvir-mail.test']);
        User::factory()->admin()->create(['name' => 'Nusrat Jahan', 'email' => 'nusrat@example.com']);
        $superAdmin = User::factory()->superAdmin()->create();

        foreach (['tanvir', '@tanvir-mail'] as $term) {
            $this->actingAs($superAdmin)->get(route('admin.admins.index', ['search' => $term]))
                ->assertOk()
                ->assertViewHas('search', $term)
                ->assertViewHas('administrators', fn ($page): bool => $page->pluck('name')->all() === ['Tanvir Ahmed']);
        }
    });

    // Expected: only Administrator accounts are listed (no super administrators or
    // employees), sorted by name, 15 per page: 16 administrators give 15 on page 1 and
    // the 16th on page 2.
    it('lists only administrators, by name, fifteen per page', function () {
        $superAdmin = User::factory()->superAdmin()->create(['name' => 'Aaron Super']);
        User::factory()->employee()->create(['name' => 'Aaron Employee']);
        User::factory()->admin()->count(16)->sequence(fn ($sequence) => ['name' => sprintf('Admin %02d', 16 - $sequence->index)])->create();

        $firstPage = $this->actingAs($superAdmin)->get(route('admin.admins.index'));
        $secondPage = $this->actingAs($superAdmin)->get(route('admin.admins.index', ['page' => 2]));

        $firstPage->assertViewHas('administrators', fn ($page): bool => $page->total() === 16
            && $page->count() === 15
            && $page->first()->name === 'Admin 01'
            && $page->last()->name === 'Admin 15');
        $secondPage->assertViewHas('administrators', fn ($page): bool => $page->pluck('name')->all() === ['Admin 16']);
    });

    // Expected: an administrator and an employee both get 403 Forbidden.
    it('is only open to super administrators', function () {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.admins.index'))->assertForbidden();
        $this->actingAs(User::factory()->employee()->create())->get(route('admin.admins.index'))->assertForbidden();
    });
});

describe('AdministratorController::show', function () {
    // Expected: the page of an employee's or a super administrator's account answers
    // 404 Not Found, because it only exists for administrators.
    it('reports accounts that are not administrators as not found', function () {
        $superAdmin = User::factory()->superAdmin()->create();
        $employee = User::factory()->employee()->create();

        $this->actingAs($superAdmin)->get("/admin/admins/{$employee->id}")->assertNotFound();
        $this->actingAs($superAdmin)->get("/admin/admins/{$superAdmin->id}")->assertNotFound();
    });

    // Expected: the recent activity shows only this administrator's entries, newest
    // first ("Second step" before "First step"), and the created-task count is 2.
    it('shows only the administrator\'s own activity, newest first, and counts their tasks', function () {
        $administrator = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        Task::factory()->count(2)->create(['created_by' => $administrator->id]);
        Task::factory()->create(['created_by' => $other->id]);
        ActivityLog::query()->create(['user_id' => $administrator->id, 'event' => AuditEvent::TaskCreated, 'description' => 'First step']);
        ActivityLog::query()->create(['user_id' => $administrator->id, 'event' => AuditEvent::TaskUpdated, 'description' => 'Second step']);
        ActivityLog::query()->create(['user_id' => $other->id, 'event' => AuditEvent::TaskCreated, 'description' => 'Someone else']);

        $response = $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.admins.show', $administrator));

        $response->assertOk()
            ->assertViewHas('recentActivity', fn ($page): bool => $page->pluck('description')->all() === ['Second step', 'First step'])
            ->assertViewHas('administrator', fn (User $shown): bool => $shown->is($administrator) && $shown->created_tasks_count === 2);
        $response->assertDontSeeText('Someone else');
    });

    // Expected: an administrator gets 403 Forbidden for another administrator's page and
    // for their own.
    it('is only open to super administrators', function () {
        $administrator = User::factory()->admin()->create();

        $this->actingAs($administrator)->get(route('admin.admins.show', User::factory()->admin()->create()))->assertForbidden();
        $this->actingAs($administrator)->get(route('admin.admins.show', $administrator))->assertForbidden();
    });
});
