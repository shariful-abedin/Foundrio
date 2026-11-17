<?php

/*
 * Tests for App\View\Components\Workspace\Sidebar: the menu on the left of the
 * admin and employee panels. Each role sees only the links it may use.
 *
 * Run: php artisan test tests/Feature/View/Components/Workspace/SidebarTest.php
 */

use App\Models\Inquiry;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use App\View\Components\Workspace\Sidebar;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Every route the sidebar links to for the given user.
 *
 * @return list<string>
 */
function sidebarRoutes(Sidebar $sidebar): array
{
    return collect($sidebar->sections)->flatMap(fn (array $section): array => array_column($section['items'], 'route'))->all();
}

/**
 * The badge number on one of the sidebar links.
 */
function sidebarBadge(Sidebar $sidebar, string $route): ?int
{
    return collect($sidebar->sections)->flatMap(fn (array $section): array => $section['items'])->firstWhere('route', $route)['badge'] ?? null;
}

describe('Sidebar::__construct', function () {
    // Expected: when the layout passes the unread count (5), the sidebar uses it instead of counting again.
    it('uses the unread count the layout already counted', function () {
        $sidebar = new Sidebar(User::factory()->employee()->create(), unreadNotifications: 5);

        expect($sidebar->unreadNotifications)->toBe(5)
            ->and(sidebarBadge($sidebar, 'workspace.notifications.index'))->toBe(5);
    });

    // Expected: without a count, it counts the user's own unread notifications (2).
    it('counts the unread notifications itself when no count is given', function () {
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->create();
        $employee->notify(new TaskAssigned($task, $task->creator));
        $employee->notify(new TaskAssigned($task, $task->creator));

        expect((new Sidebar($employee))->unreadNotifications)->toBe(2);
    });
});

describe('Sidebar::sectionsFor (private, via the constructor)', function () {
    // Expected: an employee sees "My work" and "Account" only, and no admin page at all.
    it('shows an employee only their own work and account', function () {
        $sidebar = new Sidebar(User::factory()->employee()->create(), 0);

        expect(array_column($sidebar->sections, 'label'))->toBe(['My work', 'Account'])
            ->and(collect(sidebarRoutes($sidebar))->filter(fn (string $route): bool => str_starts_with($route, 'admin.'))->all())->toBe([]);
    });

    // Expected: only the super administrator sees Finance, the Activity log and the Administrators list; an administrator sees "My employees".
    it('shows company-wide pages to the super administrator only', function () {
        $superAdmin = new Sidebar(User::factory()->superAdmin()->create(), 0);
        $admin = new Sidebar(User::factory()->admin()->create(), 0);

        expect(sidebarRoutes($superAdmin))->toContain('admin.finance.index', 'admin.activity.index', 'admin.admins.index')
            ->and(sidebarRoutes($admin))->not->toContain('admin.finance.index')
            ->and(sidebarRoutes($admin))->not->toContain('admin.activity.index')
            ->and(sidebarRoutes($admin))->not->toContain('admin.admins.index')
            ->and(collect($admin->sections)->firstWhere('label', 'People')['items'][0]['label'])->toBe('My employees');
    });
});

describe('Sidebar::unreadInquiries (private, via the constructor)', function () {
    // Expected: the badge counts only unread project inquiries (2), not read ones or contact messages.
    it('counts only project inquiries nobody has opened yet', function () {
        Inquiry::factory()->count(2)->create();
        Inquiry::factory()->read()->create();
        Inquiry::factory()->contactMessage()->create();

        expect(sidebarBadge(new Sidebar(User::factory()->admin()->create(), 0), 'admin.inquiries.index'))->toBe(2);
    });

    // Expected: 0 when every inquiry has been opened.
    it('shows zero when every inquiry has been read', function () {
        Inquiry::factory()->read()->count(3)->create();

        expect(sidebarBadge(new Sidebar(User::factory()->admin()->create(), 0), 'admin.inquiries.index'))->toBe(0);
    });
});

describe('Sidebar::homeRoute', function () {
    // Expected: the logo links an administrator to "admin.dashboard".
    it('links administrators to the admin dashboard', function (string $role) {
        expect((new Sidebar(User::factory()->{$role}()->create(), 0))->homeRoute())->toBe('admin.dashboard');
    })->with(['superAdmin', 'admin']);

    // Expected: the logo links an employee to "employee.dashboard".
    it('links employees to their own dashboard', function () {
        expect((new Sidebar(User::factory()->employee()->create(), 0))->homeRoute())->toBe('employee.dashboard');
    });
});
