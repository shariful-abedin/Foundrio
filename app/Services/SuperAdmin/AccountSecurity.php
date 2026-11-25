<?php

namespace App\Services\SuperAdmin;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Security controls on staff accounts: block, unblock and force logout.
 * Callers authorize the actor first (UserPolicy::manageAccountSecurity).
 *
 * A force logout is recorded in `sessions_revoked_at`, which
 * EnsureAccountIsActive compares with each session's sign-in time, so it
 * works with every session driver. Stored sessions are also deleted at once
 * when sessions are kept in the database.
 */
class AccountSecurity
{
    public function __construct(private ActivityLogger $logger) {}

    /**
     * Block the account and end its sessions. The block lasts until $until,
     * or until it is lifted when $until is null.
     */
    public function block(User $actor, User $account, string $reason, ?Carbon $until): void
    {
        $account->forceFill([
            'blocked_at' => now(),
            'blocked_until' => $until,
            'blocked_reason' => $reason,
            'blocked_by' => $actor->id,
        ]);

        $this->endSessions($account);

        $this->logger->log(AuditEvent::AccountBlocked, "Blocked the account of {$account->name}", $account, [
            'reason' => $reason,
            'until' => $until?->toIso8601String(),
            'role' => $account->role->value,
        ], $actor);
    }

    public function unblock(User $actor, User $account): bool
    {
        if ($account->blocked_at === null) {
            return false;
        }

        $account->forceFill([
            'blocked_at' => null,
            'blocked_until' => null,
            'blocked_reason' => null,
            'blocked_by' => null,
        ])->save();

        $this->logger->log(AuditEvent::AccountUnblocked, "Unblocked the account of {$account->name}", $account, ['role' => $account->role->value], $actor);

        return true;
    }

    /**
     * Sign the account out everywhere (force logout).
     */
    public function revokeSessions(User $actor, User $account, ?string $reason = null): void
    {
        $this->endSessions($account);

        $this->logger->log(AuditEvent::SessionsRevoked, "Signed {$account->name} out of every session", $account, array_filter([
            'reason' => $reason,
            'role' => $account->role->value,
        ]), $actor);
    }

    /**
     * Revoke every current session and the remember-me token, and save the
     * account (including any change already made to it).
     */
    public function endSessions(User $account): void
    {
        $account->forceFill([
            'sessions_revoked_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table((string) config('session.table', 'sessions'))
                ->where('user_id', $account->id)
                ->delete();
        }
    }
}
