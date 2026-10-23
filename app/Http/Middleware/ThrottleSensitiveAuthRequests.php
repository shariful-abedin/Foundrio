<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify throttles login and two-factor attempts itself, but not the
 * password reset endpoints. This limits those per client IP so they cannot
 * be used to flood mailboxes or brute-force reset tokens.
 */
class ThrottleSensitiveAuthRequests
{
    /**
     * Route name => maximum attempts per minute per IP.
     *
     * @var array<string, int>
     */
    private const LIMITS = [
        'password.email' => 5,
        'password.update' => 10,
        'password.confirm' => 10,
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();

        if ($request->isMethod('POST') && $routeName !== null && isset(self::LIMITS[$routeName])) {
            $key = 'auth-sensitive:'.$routeName.'|'.$request->ip();

            if (RateLimiter::tooManyAttempts($key, self::LIMITS[$routeName])) {
                abort(Response::HTTP_TOO_MANY_REQUESTS);
            }

            RateLimiter::hit($key, 60);
        }

        return $next($request);
    }
}
