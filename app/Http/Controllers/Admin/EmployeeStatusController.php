<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEmployeeStatusRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class EmployeeStatusController extends Controller
{
    /**
     * Activate or deactivate an employee account. A deactivated employee is
     * signed out on their next request (EnsureAccountIsActive) and cannot
     * sign in again until reactivated.
     */
    public function __invoke(UpdateEmployeeStatusRequest $request, User $employee, ActivityLogger $logger): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        if ($employee->is_active !== $isActive) {
            $employee->is_active = $isActive;
            $employee->save();

            $logger->log(
                $isActive ? AuditEvent::EmployeeActivated : AuditEvent::EmployeeDeactivated,
                ($isActive ? 'Activated' : 'Deactivated')." employee account of {$employee->name}",
                $employee,
            );
        }

        return to_route('admin.employees.show', $employee)
            ->with('status', $isActive ? __('The account is active.') : __('The account is deactivated. :name can no longer sign in.', ['name' => $employee->name]));
    }
}
