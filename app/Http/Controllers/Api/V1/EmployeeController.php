<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEmployeeRequest;
use App\Http\Requests\Admin\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\User;
use App\Services\EmployeeAccounts;
use Illuminate\Support\Facades\Gate;

/**
 * Employee accounts over JSON. Validation, authorization and the account
 * rules are the admin pages' own (App\Http\Requests\Admin,
 * App\Policies\UserPolicy and App\Services\EmployeeAccounts).
 */
class EmployeeController extends Controller
{
    /**
     * Create an employee with a temporary password they must replace at
     * first sign-in. Responds 201.
     */
    public function store(StoreEmployeeRequest $request, EmployeeAccounts $accounts): EmployeeResource
    {
        $employee = $accounts->create($request->user(), $request->accountDetails(), $request->profileDetails(), $request->validated('manager_id'));

        return new EmployeeResource($employee->load('employeeProfile.manager'));
    }

    public function show(User $employee): EmployeeResource
    {
        Gate::authorize('viewEmployee', $employee);

        return new EmployeeResource($employee->load('employeeProfile.manager'));
    }

    /**
     * Edit the account and staff profile. The password is never changed here.
     */
    public function update(UpdateEmployeeRequest $request, User $employee, EmployeeAccounts $accounts): EmployeeResource
    {
        $accounts->update($request->user(), $employee, $request->accountDetails(), $request->profileDetails(), $request->validated('manager_id'));

        return new EmployeeResource($employee->load('employeeProfile.manager'));
    }
}
