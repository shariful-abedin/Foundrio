<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of an account that an administrator has deactivated, so
 * deactivation takes effect immediately rather than at the next login. A
 * session left over from an account that is not staff (the retired User
 * role) is ended the same way, since only staff may be signed in.
 *
 * Super Admin security controls are enforced here too: a blocked account is
 * signed out, and so is every session that started before the account's
 * sessions were revoked (force logout). The sign-in time is kept in the
 * session by App\Listeners\RecordAuthenticationActivity.
 */
class EnsureAccountIsActive
{
    /**
     * Session key holding the Unix time the user signed in.
     */
    public const SIGNED_IN_AT = 'auth.signed_in_at';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $message = match (true) {
            ! $user->is_active => __('Your account is not active. Please contact an administrator.'),
            ! $user->isStaff() => __('This account cannot sign in. Please contact an administrator.'),
            $user->isBlocked() => __('Your account has been blocked. Please contact an administrator.'),
            $this->sessionWasRevoked($request) => __('You have been signed out by an administrator. Please sign in again.'),
            default => null,
        };

        if ($message === null) {
            return $next($request);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        abort_if($request->expectsJson(), Response::HTTP_FORBIDDEN, $message);

        return redirect()->route('admin.login')->withErrors(['email' => $message]);
    }

    /**
     * Whether a Super Admin revoked the user's sessions after this session
     * began. A session without a recorded sign-in time predates the
     * revocation.
     */
    private function sessionWasRevoked(Request $request): bool
    {
        $revokedAt = $request->user()->sessions_revoked_at;

        if ($revokedAt === null) {
            return false;
        }

        return (int) $request->session()->get(self::SIGNED_IN_AT, 0) <= $revokedAt->getTimestamp();
    }
}
