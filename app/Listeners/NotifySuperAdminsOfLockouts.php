<?php

namespace App\Listeners;

use App\Notifications\SecurityAlert;
use App\Services\SuperAdminNotifier;
use App\Services\SystemSettings;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Alerts Super Admins when sign-in is locked after repeated failures. Every
 * refused attempt fires a Lockout event, so one alert is sent per address
 * (or per client, when no address was given) per lockout window.
 */
class NotifySuperAdminsOfLockouts
{
    public function __construct(private SuperAdminNotifier $notifier, private SystemSettings $settings) {}

    public function handle(Lockout $event): void
    {
        $email = Str::limit(Str::lower(trim((string) $event->request->input('email', ''))), 190, '');
        $subject = $email !== '' ? $email : 'IP '.$event->request->ip();

        if (! Cache::add('security-alert:lockout:'.hash('sha256', $subject), true, $this->settings->lockoutSeconds())) {
            return;
        }

        $this->notifier->notify(new SecurityAlert(
            'Sign-in locked',
            "Sign-in for {$subject} was locked after repeated failed attempts (from IP {$event->request->ip()}).",
        ), 'security_alerts');
    }
}
