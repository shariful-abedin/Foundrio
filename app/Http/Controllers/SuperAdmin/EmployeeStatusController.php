<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEmployeeStatusRequest;
use App\Models\User;
use App\Services\EmployeeAccounts;
use Illuminate\Http\RedirectResponse;

class EmployeeStatusController extends Controller
{
    /**
     * Activate or deactivate an employee account, overriding their
     * administrator's decision if need be.
     */
    public function __invoke(UpdateEmployeeStatusRequest $request, User $employee, EmployeeAccounts $accounts): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        $accounts->setActive($request->user(), $employee, $isActive);

        return to_route('super-admin.employees.show', $employee)->with('status', $isActive
            ? __(':name’s account is active.', ['name' => $employee->name])
            : __(':name’s account is deactivated. They can no longer sign in.', ['name' => $employee->name]));
    }
}
