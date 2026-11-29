<?php

namespace App\View\Components\SuperAdmin;

use App\Models\Project;
use App\Models\User;
use App\Services\SuperAdmin\CompanyLogo;
use App\Services\SystemSettings;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Navigation of the Super Admin panel. Badges are live counts of things
 * waiting for the Super Admin: unread notifications, projects awaiting
 * approval and blocked accounts.
 *
 * A section marked `pinned` is always shown as plain links; every other
 * section is a dropdown group with its own icon.
 */
class Sidebar extends Component
{
    /**
     * @var list<array{label: string, icon: string, pinned?: bool, items: list<array{label: string, route: string, active: string, icon: string, badge?: int, badgeLabel?: string}>}>
     */
    public array $sections;

    public string $companyName;

    public ?string $logoVersion;

    public function __construct(public User $user, public int $unreadNotifications, SystemSettings $settings, CompanyLogo $logo)
    {
        $this->companyName = $settings->companyName();
        $this->logoVersion = $logo->version();
        $this->sections = $this->sections();
    }

    /**
     * @return list<array{label: string, icon: string, pinned?: bool, items: list<array{label: string, route: string, active: string, icon: string, badge?: int, badgeLabel?: string}>}>
     */
    private function sections(): array
    {
        return [
            ['label' => 'Overview', 'icon' => 'grid', 'pinned' => true, 'items' => [
                ['label' => 'Dashboard', 'route' => 'super-admin.dashboard', 'active' => 'super-admin.dashboard', 'icon' => 'grid'],
                ['label' => 'Notifications', 'route' => 'super-admin.notifications.index', 'active' => 'super-admin.notifications.*', 'icon' => 'bell', 'badge' => $this->unreadNotifications, 'badgeLabel' => 'unread'],
            ]],
            ['label' => 'Organisation', 'icon' => 'users', 'items' => [
                ['label' => 'Administrators', 'route' => 'super-admin.admins.index', 'active' => 'super-admin.admins.*', 'icon' => 'shield'],
                ['label' => 'Employees', 'route' => 'super-admin.employees.index', 'active' => 'super-admin.employees.*', 'icon' => 'users'],
                ['label' => 'Designations', 'route' => 'super-admin.designations.index', 'active' => 'super-admin.designations.*', 'icon' => 'id-badge'],
                ['label' => 'Roles & permissions', 'route' => 'super-admin.permissions.edit', 'active' => 'super-admin.permissions.*', 'icon' => 'key'],
            ]],
            ['label' => 'Operations', 'icon' => 'building', 'items' => [
                ['label' => 'Projects', 'route' => 'super-admin.projects.index', 'active' => 'super-admin.projects.*', 'icon' => 'folder', 'badge' => Project::query()->awaitingApproval()->count(), 'badgeLabel' => 'awaiting approval'],
                ['label' => 'Tasks', 'route' => 'super-admin.tasks.index', 'active' => 'super-admin.tasks.*', 'icon' => 'tasks'],
                ['label' => 'Finance', 'route' => 'super-admin.finance.index', 'active' => 'super-admin.finance.*', 'icon' => 'wallet'],
            ]],
            ['label' => 'Governance', 'icon' => 'shield', 'items' => [
                ['label' => 'Reports & exports', 'route' => 'super-admin.reports.index', 'active' => 'super-admin.reports.*', 'icon' => 'chart'],
                ['label' => 'Activity log', 'route' => 'super-admin.activity.index', 'active' => 'super-admin.activity.*', 'icon' => 'clock'],
                ['label' => 'Security', 'route' => 'super-admin.security.index', 'active' => 'super-admin.security.*', 'icon' => 'lock', 'badge' => User::query()->staff()->blocked()->count(), 'badgeLabel' => 'blocked'],
            ]],
            ['label' => 'System', 'icon' => 'cog', 'items' => [
                ['label' => 'Settings', 'route' => 'super-admin.settings.edit', 'active' => 'super-admin.settings.*', 'icon' => 'cog'],
                ['label' => 'Backup & restore', 'route' => 'super-admin.backups.index', 'active' => 'super-admin.backups.*', 'icon' => 'database'],
            ]],
        ];
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.super-admin.sidebar');
    }
}
