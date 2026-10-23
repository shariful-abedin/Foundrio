<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accounts provisioned by an administrator start with a temporary password.
 * Until the owner replaces it, every panel route redirects to the
 * password change screen.
 */
class EnsurePasswordIsChanged
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->mustChangePassword()) {
            if ($request->expectsJson()) {
                abort(Response::HTTP_FORBIDDEN, __('You must change your temporary password before continuing.'));
            }

            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
