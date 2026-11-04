<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Proxy pattern, Subject: the single operation every login goes through.
 *
 * Fortify's login pipeline (the client) only knows this interface. The
 * container resolves it to AuthenticationProxy, which guards access to
 * RealAuthenticationService. Both implement this interface, so the client
 * cannot tell them apart.
 */
interface AuthenticationService
{
    /**
     * The user the submitted email address and password belong to, or null
     * when they do not match an account that may sign in here.
     */
    public function authenticate(Request $request): ?User;
}
