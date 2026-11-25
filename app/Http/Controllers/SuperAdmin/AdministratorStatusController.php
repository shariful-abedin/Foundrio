<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdministratorStatusRequest;
use App\Models\User;
use App\Services\SuperAdmin\AdministratorAccounts;
use Illuminate\Http\RedirectResponse;

class AdministratorStatusController extends Controller
{
    /**
     * Enable or disable an administrator account. A disabled administrator
     * is signed out on their next request and cannot sign in.
     */
    public function __invoke(UpdateAdministratorStatusRequest $request, User $administrator, AdministratorAccounts $accounts): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        $accounts->setActive($request->user(), $administrator, $isActive);

        return to_route('super-admin.admins.show', $administrator)->with('status', $isActive
            ? __(':name’s account is enabled.', ['name' => $administrator->name])
            : __(':name’s account is disabled. They can no longer sign in.', ['name' => $administrator->name]));
    }
}
