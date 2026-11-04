<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The staff sign-in form is shown even to someone already signed in. Before
 * a new sign-in attempt, whoever is signed in is signed out (and the sign-out
 * audited) and their session discarded, so nothing from it, such as a recent
 * password confirmation, carries over to the next account.
 */
class EndCurrentSession
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
