<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\TransferEmployeeRequest;
use App\Models\User;
use App\Services\EmployeeAccounts;
use Illuminate\Http\RedirectResponse;

class EmployeeTransferController extends Controller
{
    /**
     * Move the employee to another administrator and/or department.
     */
    public function __invoke(TransferEmployeeRequest $request, User $employee, EmployeeAccounts $accounts): RedirectResponse
    {
        $changes = $accounts->transfer($request->user(), $employee, $request->manager(), $request->department(), (string) $request->validated('reason'));

        return to_route('super-admin.employees.show', $employee)->with('status', $changes === []
            ? __('Nothing changed: :name already works there.', ['name' => $employee->name])
            : __(':name was transferred.', ['name' => $employee->name]));
    }
}
