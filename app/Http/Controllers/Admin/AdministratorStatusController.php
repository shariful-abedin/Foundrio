<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdministratorStatusRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class AdministratorStatusController extends Controller
{
    /**
     * Activate or deactivate an administrator account. A deactivated
     * administrator is signed out on their next request.
     */
    public function __invoke(UpdateAdministratorStatusRequest $request, User $administrator, ActivityLogger $logger): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        if ($administrator->is_active !== $isActive) {
            $administrator->is_active = $isActive;
            $administrator->save();

            $logger->log(
                $isActive ? AuditEvent::AdminActivated : AuditEvent::AdminDeactivated,
                ($isActive ? 'Activated' : 'Deactivated')." administrator account of {$administrator->name}",
                $administrator,
            );
        }

        return to_route('admin.admins.show', $administrator)
            ->with('status', $isActive ? __('The account is active.') : __('The account is deactivated. :name can no longer sign in.', ['name' => $administrator->name]));
    }
}
