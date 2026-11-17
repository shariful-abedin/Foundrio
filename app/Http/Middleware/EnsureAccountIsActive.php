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
 */
class EnsureAccountIsActive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && (! $user->is_active || ! $user->isStaff())) {
            $message = $user->is_active
                ? __('This account cannot sign in. Please contact an administrator.')
                : __('Your account is not active. Please contact an administrator.');

            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort_if($request->expectsJson(), Response::HTTP_FORBIDDEN, $message);

            return redirect()->route('admin.login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
