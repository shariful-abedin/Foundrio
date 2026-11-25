<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdatePermissionsRequest;
use App\Models\ActivityLog;
use App\Services\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Role & permission management: which actions administrators and employees
 * may use. Enforced in the policies (App\Policies) and gates, so the admin
 * panel, the employee area and the JSON API all follow the same matrix.
 */
class PermissionController extends Controller
{
    public function edit(PermissionRegistry $permissions): View
    {
        Gate::authorize('manage-permissions');

        return view('super-admin.permissions.edit', [
            'matrix' => $permissions->matrix(),
            'history' => ActivityLog::query()->with('user')->where('event', AuditEvent::PermissionsUpdated)->latest('id')->limit(5)->get(),
        ]);
    }

    public function update(UpdatePermissionsRequest $request, PermissionRegistry $permissions): RedirectResponse
    {
        $changes = $permissions->update($request->grantedPermissions(), $request->user());

        return to_route('super-admin.permissions.edit')->with('status', $changes === []
            ? __('No permissions changed.')
            : trans_choice(':count permission changed. It applies immediately.|:count permissions changed. They apply immediately.', count($changes), ['count' => count($changes)]));
    }
}
