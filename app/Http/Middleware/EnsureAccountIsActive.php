<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of an account that an administrator has deactivated, so
 * deactivation takes effect immediately rather than at the next login.
 */
class EnsureAccountIsActive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort_if($request->expectsJson(), Response::HTTP_FORBIDDEN, __('Your account is not active. Please contact an administrator.'));

            return redirect()->route('login')->withErrors([
                'email' => __('Your account is not active. Please contact an administrator.'),
            ]);
        }

        return $next($request);
    }
}
