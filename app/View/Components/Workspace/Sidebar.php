<?php

namespace App\View\Components\Workspace;

use App\Models\Inquiry;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Navigation of the staff workspace. Each role gets its own menu: links to
 * features a role cannot use are never rendered (the routes refuse them
 * anyway).
 */
class Sidebar extends Component
{
    /**
     * @var list<array{label: string, items: list<array{label: string, route: string, active: string, icon: string, badge?: int}>}>
     */
    public array $sections;

    public int $unreadNotifications;

    /**
     * @param  int|null  $unreadNotifications  already counted by the layout, which shares it with the top bar
     */
    public function __construct(public User $user, ?int $unreadNotifications = null)
    {
        $this->unreadNotifications = $unreadNotifications ?? $user->unreadNotifications()->count();
        $this->sections = $this->sectionsFor($user);
    }

    /**
     * @return list<array{label: string, items: list<array{label: string, route: string, active: string, icon: string, badge?: int}>}>
     */
    private function sectionsFor(User $user): array
    {
        $account = [
            'label' => 'Account',
            'items' => [
                ['label' => 'Notifications', 'route' => 'workspace.notifications.index', 'active' => 'workspace.notifications.*', 'icon' => 'bell', 'badge' => $this->unreadNotifications],
                ['label' => 'My profile', 'route' => 'workspace.profile.show', 'active' => 'workspace.profile.*', 'icon' => 'user'],
            ],
        ];

        if ($user->isEmployee()) {
            return [
                ['label' => 'My work', 'items' => [
                    ['label' => 'Dashboard', 'route' => 'employee.dashboard', 'active' => 'employee.dashboard', 'icon' => 'grid'],
                    ['label' => 'My tasks', 'route' => 'employee.tasks.index', 'active' => 'employee.tasks.*', 'icon' => 'tasks'],
                ]],
                $account,
            ];
        }

        // Administrators: grouped by what the links are about rather than by who may use them.
        $people = [
            ['label' => $user->isSuperAdmin() ? 'Employees' : 'My employees', 'route' => 'admin.employees.index', 'active' => 'admin.employees.*', 'icon' => 'users'],
        ];

        if ($user->isSuperAdmin()) {
            $people[] = ['label' => 'Administrators', 'route' => 'admin.admins.index', 'active' => 'admin.admins.*', 'icon' => 'shield'];
        }

        $sections = [
            ['label' => 'Overview', 'items' => [
                ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'grid'],
                ['label' => 'Reports', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'icon' => 'chart'],
            ]],
            ['label' => 'Work', 'items' => [
                ['label' => 'Project inquiries', 'route' => 'admin.inquiries.index', 'active' => 'admin.inquiries.*', 'icon' => 'consult', 'badge' => $this->unreadInquiries()],
                ['label' => 'Projects', 'route' => 'admin.projects.index', 'active' => 'admin.projects.*', 'icon' => 'folder'],
                ['label' => 'Tasks', 'route' => 'admin.tasks.index', 'active' => 'admin.tasks.*', 'icon' => 'tasks'],
            ]],
            ['label' => 'People', 'items' => $people],
        ];

        if ($user->isSuperAdmin()) {
            $sections[] = ['label' => 'Company', 'items' => [
                ['label' => 'Finance', 'route' => 'admin.finance.index', 'active' => 'admin.finance.*', 'icon' => 'wallet'],
                ['label' => 'Activity log', 'route' => 'admin.activity.index', 'active' => 'admin.activity.*', 'icon' => 'clock'],
            ]];
        }

        $sections[] = $account;

        return $sections;
    }

    /**
     * Project inquiries from the public form that no administrator has opened yet.
     */
    private function unreadInquiries(): int
    {
        return Inquiry::query()->quoteRequests()->whereNull('read_at')->count();
    }

    public function homeRoute(): string
    {
        return $this->user->role->homeRoute();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.workspace.sidebar');
    }
}
