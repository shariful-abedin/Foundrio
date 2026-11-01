<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MarkNotificationsReadController extends Controller
{
    /**
     * Mark all of the signed-in user's notifications as read.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return to_route('workspace.notifications.index')->with('status', __('All notifications marked as read.'));
    }
}
