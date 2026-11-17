<?php

/*
 * Tests for App\View\Components\Workspace\Topbar: the bar across the top of the
 * admin and employee panels (breadcrumb, home link and notification bell).
 *
 * Run: php artisan test tests/Feature/View/Components/Workspace/TopbarTest.php
 */

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use App\View\Components\Workspace\Topbar;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Topbar::__construct', function () {
    // Expected: the page title and the unread count passed in by the layout (3) are used as given.
    it('keeps the title and the unread count from the layout', function () {
        $topbar = new Topbar(User::factory()->admin()->create(), title: 'Projects', unreadNotifications: 3);

        expect($topbar->title)->toBe('Projects')
            ->and($topbar->unreadNotifications)->toBe(3);
    });

    // Expected: without a count, only the user's own unread notifications are counted (1, not the colleague's).
    it('counts only the user\'s own unread notifications when no count is given', function () {
        $employee = User::factory()->employee()->create();
        $colleague = User::factory()->employee()->create();
        $task = Task::factory()->create();
        $employee->notify(new TaskAssigned($task, $task->creator));
        $colleague->notify(new TaskAssigned($task, $task->creator));

        expect((new Topbar($employee, title: 'Dashboard'))->unreadNotifications)->toBe(1);
    });
});

describe('Topbar::homeRoute', function () {
    // Expected: "admin.dashboard" for the super administrator.
    it('links the super administrator to the admin dashboard', function () {
        expect((new Topbar(User::factory()->superAdmin()->create(), 'Dashboard', 0))->homeRoute())->toBe('admin.dashboard');
    });

    // Expected: "employee.dashboard" for an employee.
    it('links an employee to the employee dashboard', function () {
        expect((new Topbar(User::factory()->employee()->create(), 'Dashboard', 0))->homeRoute())->toBe('employee.dashboard');
    });
});

describe('Topbar::panelName', function () {
    // Expected: "Admin panel" for both administrator roles.
    it('names the admin panel for administrators', function (string $role) {
        expect((new Topbar(User::factory()->{$role}()->create(), 'Dashboard', 0))->panelName())->toBe('Admin panel');
    })->with(['superAdmin', 'admin']);

    // Expected: "My workspace" for an employee.
    it('names the employee panel "My workspace"', function () {
        expect((new Topbar(User::factory()->employee()->create(), 'Dashboard', 0))->panelName())->toBe('My workspace');
    });
});
