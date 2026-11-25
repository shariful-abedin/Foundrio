<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\BlockAccountRequest;
use App\Models\User;
use App\Services\SuperAdmin\AccountSecurity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Block, unblock and force logout. The policy protects the signed-in Super
 * Admin's own account and the original Super Admin account, and only the
 * original Super Admin may restrict another Super Admin.
 */
class AccountSecurityController extends Controller
{
    public function block(BlockAccountRequest $request, User $account, AccountSecurity $security): RedirectResponse
    {
        $security->block($request->user(), $account, (string) $request->validated('reason'), $request->until());

        return back()->with('status', __(':name is blocked and was signed out everywhere.', ['name' => $account->name]));
    }

    public function unblock(Request $request, User $account, AccountSecurity $security): RedirectResponse
    {
        Gate::authorize('manageAccountSecurity', $account);

        $security->unblock($request->user(), $account);

        return back()->with('status', __(':name can sign in again.', ['name' => $account->name]));
    }

    public function logout(Request $request, User $account, AccountSecurity $security): RedirectResponse
    {
        Gate::authorize('manageAccountSecurity', $account);

        $security->revokeSessions($request->user(), $account);

        return back()->with('status', __(':name was signed out of every session.', ['name' => $account->name]));
    }
}
