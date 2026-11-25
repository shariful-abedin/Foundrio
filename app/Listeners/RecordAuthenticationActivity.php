<?php

namespace App\Listeners;

use App\Enums\AuditEvent;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

/**
 * Records authentication events in the audit log. Submitted passwords are
 * never read; for failed attempts only the (normalised) email is kept.
 */
class RecordAuthenticationActivity
{
    public function __construct(private ActivityLogger $logger) {}

    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->saveQuietly();

        // Lets a Super Admin's "force logout" end sessions that began before it.
        if (request()->hasSession()) {
            request()->session()->put(EnsureAccountIsActive::SIGNED_IN_AT, now()->getTimestamp());
        }

        $this->logger->log(AuditEvent::Login, 'Signed in', $event->user, actor: $event->user);
    }

    public function handleFailed(Failed $event): void
    {
        $email = Str::limit(Str::lower((string) ($event->credentials['email'] ?? '')), 190, '');

        $this->logger->log(
            AuditEvent::LoginFailed,
            'Failed sign-in attempt',
            properties: ['email' => $email],
            actor: $event->user instanceof User ? $event->user : null,
        );
    }

    public function handleLockout(Lockout $event): void
    {
        $email = Str::limit(Str::lower((string) $event->request->input('email', '')), 190, '');

        $this->logger->log(AuditEvent::Lockout, 'Too many sign-in attempts', properties: ['email' => $email]);
    }

    public function handleLogout(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->logger->log(AuditEvent::Logout, 'Signed out', $event->user, actor: $event->user);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->logger->log(AuditEvent::PasswordReset, 'Password reset with an emailed verification code', $event->user, actor: $event->user);
    }

    public function handleTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->logger->log(AuditEvent::TwoFactorEnabled, 'Two-factor authentication enabled', $event->user, actor: $event->user);
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $this->logger->log(AuditEvent::TwoFactorDisabled, 'Two-factor authentication disabled', $event->user, actor: $event->user);
    }
}
