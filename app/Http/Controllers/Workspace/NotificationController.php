<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * The signed-in user's notifications, newest first.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('workspace.notifications', [
            'notifications' => $user->notifications()->paginate(20),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Mark one of the user's own notifications as read and open what it is
     * about. Another user's notification is not found. Only links into this
     * application are followed.
     */
    public function show(Request $request, string $notification): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $record = $user->notifications()->findOrFail($notification);
        $record->markAsRead();

        $url = (string) ($record->data['url'] ?? '');
        $appUrl = rtrim(url('/'), '/');

        return $url !== '' && ($url === $appUrl || str_starts_with($url, $appUrl.'/'))
            ? redirect()->to($url)
            : to_route('workspace.notifications.index');
    }
}
