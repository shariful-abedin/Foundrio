<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\ResetAdministratorPasswordRequest;
use App\Models\User;
use App\Services\SuperAdmin\AdministratorAccounts;
use Illuminate\Http\RedirectResponse;

class AdministratorPasswordController extends Controller
{
    /**
     * Set a temporary password the administrator must replace at their next
     * sign-in; every session they have open is ended.
     */
    public function __invoke(ResetAdministratorPasswordRequest $request, User $administrator, AdministratorAccounts $accounts): RedirectResponse
    {
        $accounts->resetPassword($request->user(), $administrator, (string) $request->validated('password'));

        return to_route('super-admin.admins.show', $administrator)->with('status', __('The password was reset and :name was signed out everywhere. Share the temporary password privately; they must choose a new one when they sign in.', ['name' => $administrator->name]));
    }
}
