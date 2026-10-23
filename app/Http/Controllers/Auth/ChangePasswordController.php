<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ChangePasswordController extends Controller
{
    /**
     * Show the password change form, which submits to Fortify's
     * `user-password.update` route. Accounts still using a temporary password
     * are sent here by the `password.changed` middleware.
     */
    public function __invoke(Request $request): View
    {
        return view('auth.change-password', [
            'user' => $request->user(),
        ]);
    }
}
