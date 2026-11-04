<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEmployeeStatusRequest;
use App\Models\User;
use App\Services\EmployeeAccounts;
use Illuminate\Http\RedirectResponse;

class EmployeeStatusController extends Controller
{
    /**
     * Activate or deactivate an employee account. A deactivated employee is
     * signed out on their next request (EnsureAccountIsActive) and cannot
     * sign in again until reactivated.
     *
     * When the button was used on the employee list, the list is shown
     * again with its search and filters; otherwise the employee's profile.
     */
    public function __invoke(UpdateEmployeeStatusRequest $request, User $employee, EmployeeAccounts $accounts): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        $accounts->setActive($request->user(), $employee, $isActive);

        $listUrl = route('admin.employees.index');
        $previousUrl = url()->previous();
        $cameFromList = $previousUrl === $listUrl || str_starts_with($previousUrl, $listUrl.'?');

        return redirect()->to($cameFromList ? $previousUrl : route('admin.employees.show', $employee))
            ->with('status', $isActive ? __(':name’s account is active.', ['name' => $employee->name]) : __('The account is deactivated. :name can no longer sign in.', ['name' => $employee->name]));
    }
}
