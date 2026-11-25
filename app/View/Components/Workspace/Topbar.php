<?php

namespace App\View\Components\Workspace;

use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Top bar of the staff workspace (admin and employee panels) on large
 * screens: where you are, your unread notifications and your account. Below
 * the lg breakpoint the sidebar's own top bar takes its place.
 */
class Topbar extends Component
{
    public int $unreadNotifications;

    /**
     * @param  int|null  $unreadNotifications  already counted by the layout, which shares it with the sidebar
     */
    public function __construct(public User $user, public string $title, ?int $unreadNotifications = null)
    {
        $this->unreadNotifications = $unreadNotifications ?? $user->unreadNotifications()->count();
    }

    /**
     * The dashboard of this workspace: the admin dashboard for super
     * administrators and administrators, the employee dashboard otherwise.
     */
    public function homeRoute(): string
    {
        return $this->user->hasAdministrativeRole() ? 'admin.dashboard' : $this->user->role->homeRoute();
    }

    /**
     * The first breadcrumb: the panel the signed-in user works in.
     */
    public function panelName(): string
    {
        return $this->user->hasAdministrativeRole() ? 'Admin panel' : 'My workspace';
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.workspace.topbar');
    }
}
