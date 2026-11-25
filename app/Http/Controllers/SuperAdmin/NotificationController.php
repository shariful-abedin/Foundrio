<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The Super Admin's own notifications. Opening one uses the shared
 * workspace action, which marks it read and only follows links into this
 * application.
 */
class NotificationController extends Controller
{
    /**
     * Newest first.
     */
    public function index(Request $request): View
    {
        Gate::authorize('access-super-admin-panel');

        /** @var User $user */
        $user = $request->user();

        return view('super-admin.notifications', [
            'notifications' => $user->notifications()->paginate(20),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        Gate::authorize('access-super-admin-panel');

        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return to_route('super-admin.notifications.index')->with('status', __('All notifications marked as read.'));
    }
}
