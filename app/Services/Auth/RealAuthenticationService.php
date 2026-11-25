<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Proxy pattern, Real Subject: looks the account up and verifies the password
 * against its stored hash. It knows nothing about attempt limits and is only
 * reached through AuthenticationProxy.
 */
class RealAuthenticationService implements AuthenticationService
{
    public function authenticate(Request $request): ?User
    {
        $user = User::query()
            ->where('email', Str::lower($request->string('email')->toString()))
            ->first();

        if ($user === null) {
            // Spend comparable time when the account does not exist so the
            // response time does not reveal which emails are registered.
            Hash::check($request->string('password')->toString(), '$2y$12$'.str_repeat('a', 53));

            return null;
        }

        // A deactivated account, or one a Super Admin has blocked, gets the
        // same generic failure as a wrong password.
        if (! $user->is_active || $user->isBlocked() || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return null;
        }

        // Only staff sign in: super administrators, administrators and
        // employees; LoginResponse then sends each to their own dashboard.
        // An account with the retired User role gets the generic failure on
        // every sign-in route, so nothing reveals that it exists.
        if (! $user->isStaff()) {
            return null;
        }

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $request->string('password')->toString()])->saveQuietly();
        }

        return $user;
    }
}
