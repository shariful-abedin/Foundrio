<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

/**
 * Delivers notifications to every active Super Admin, honouring the
 * notification switches in System Settings. Delivery problems (for example
 * an unreachable mail server) are reported but never interrupt the action
 * that caused the notification.
 */
class SuperAdminNotifier
{
    public function __construct(private SystemSettings $settings) {}

    /**
     * @param  string  $channel  the System Settings switch, e.g. "security_alerts"
     */
    public function notify(Notification $notification, string $channel): void
    {
        if (! $this->settings->notifies($channel)) {
            return;
        }

        $recipients = User::query()->superAdmins()->active()->get();

        if ($recipients->isEmpty()) {
            return;
        }

        rescue(fn () => Notifier::send($recipients, $notification));
    }
}
