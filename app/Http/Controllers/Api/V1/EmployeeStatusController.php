<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEmployeeStatusRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\User;
use App\Services\EmployeeAccounts;

class EmployeeStatusController extends Controller
{
    /**
     * Deactivate (`is_active: false`) or reactivate (`is_active: true`) an
     * employee account. Nothing is deleted; a deactivated employee cannot
     * sign in until reactivated.
     */
    public function __invoke(UpdateEmployeeStatusRequest $request, User $employee, EmployeeAccounts $accounts): EmployeeResource
    {
        $accounts->setActive($request->user(), $employee, $request->boolean('is_active'));

        return new EmployeeResource($employee->load('employeeProfile.manager'));
    }
}
