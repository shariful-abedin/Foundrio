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

        if (! $user->is_active || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return null;
        }

        // The staff sign-in form (/admin/login) accepts super administrators,
        // administrators and employees; LoginResponse then sends each to
        // their own dashboard. Other accounts get the generic failure, so
        // the form reveals nothing.
        if ($request->routeIs('admin.login.store') && ! $user->isStaff()) {
            return null;
        }

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $request->string('password')->toString()])->saveQuietly();
        }

        return $user;
    }
}
