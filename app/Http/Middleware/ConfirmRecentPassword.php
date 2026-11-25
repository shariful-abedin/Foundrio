<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sensitive Super Admin operations (backups, email server, login rules,
 * permissions, administrator passwords and deletion) need the password to
 * have been confirmed within the last TIMEOUT_SECONDS, which is much shorter
 * than the application-wide confirmation window.
 *
 * Unlike Laravel's RequirePassword, a form submission that needs a fresh
 * confirmation returns the user to the page the form was on afterwards
 * (instead of sending a GET to an address that only accepts the form), so
 * nothing is changed until they have confirmed and submitted again.
 */
class ConfirmRecentPassword
{
    public const TIMEOUT_SECONDS = 15 * 60;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        if (now()->getTimestamp() - $confirmedAt <= self::TIMEOUT_SECONDS) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Password confirmation required.')], Response::HTTP_LOCKED);
        }

        $request->session()->put('url.intended', $request->isMethod('GET') ? $request->fullUrl() : $this->safePreviousUrl());

        return redirect()->route('password.confirm');
    }

    /**
     * The page the form was submitted from, when it belongs to the Super
     * Admin panel; the dashboard otherwise.
     */
    private function safePreviousUrl(): string
    {
        $previous = url()->previous();
        $panel = url('super-admin');

        return $previous === $panel || str_starts_with($previous, $panel.'/') ? $previous : route('super-admin.dashboard');
    }
}
