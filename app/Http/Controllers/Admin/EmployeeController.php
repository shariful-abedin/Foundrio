<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\Department;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyEmployeeRequest;
use App\Http\Requests\Admin\StoreEmployeeRequest;
use App\Http\Requests\Admin\UpdateEmployeeRequest;
use App\Models\ActivityLog;
use App\Models\EmployeeProfile;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    /**
     * Employees the signed-in user manages, with their task figures,
     * searchable by name, email or staff code and filterable by department,
     * account status and (for super administrators) managing administrator.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAnyEmployees', User::class);

        /** @var User $user */
        $user = $request->user();

        /** @var array{search?: string, department?: string, status?: string, manager?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'department' => [Rule::enum(Department::class)],
            'status' => [Rule::in(['active', 'inactive'])],
            'manager' => ['integer'],
        ])->valid();

        $search = $filters['search'] ?? '';
        $department = Department::tryFrom($filters['department'] ?? '');
        $status = $filters['status'] ?? null;
        $managerId = $user->isSuperAdmin() && isset($filters['manager']) ? (int) $filters['manager'] : null;

        $employees = User::query()
            ->manageableBy($user)
            ->with('employeeProfile.manager')
            ->withTaskStatistics()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhereHas('employeeProfile', fn (Builder $profile) => $profile->where('employee_code', 'like', "%{$search}%"))))
            ->when($department, fn (Builder $query, Department $department) => $query->whereHas('employeeProfile', fn (Builder $profile) => $profile->where('department', $department)))
            ->when($status, fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'))
            ->when($managerId, fn (Builder $query, int $managerId) => $query->whereHas('employeeProfile', fn (Builder $profile) => $profile->where('managed_by', $managerId)))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.employees.index', [
            'employees' => $employees,
            'search' => $search,
            'department' => $department,
            'status' => $status,
            'managerId' => $managerId,
            'departments' => Department::options(),
            'managers' => $user->isSuperAdmin() ? User::query()->admins()->orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('createEmployee', User::class);

        return view('admin.employees.create', [
            'departments' => Department::options(),
            'managers' => $this->managerOptions($request->user()),
        ]);
    }

    /**
     * Create the account with a temporary password the employee must replace
     * at first sign-in. An administrator becomes the employee's manager; a
     * super administrator chooses one.
     */
    public function store(StoreEmployeeRequest $request, ActivityLogger $logger): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $employee = DB::transaction(function () use ($request, $actor): User {
            $employee = new User($request->safe()->only(['name', 'email', 'password']));
            $employee->role = UserRole::Employee;
            $employee->is_active = true;
            $employee->password_changed_at = null;
            $employee->save();

            $profile = new EmployeeProfile($request->profileDetails());
            $profile->employee_code = EmployeeProfile::codeFor($employee);
            $profile->managed_by = $actor->isSuperAdmin() ? $request->validated('manager_id') : $actor->id;
            $employee->employeeProfile()->save($profile);

            return $employee;
        });

        $logger->log(AuditEvent::EmployeeCreated, "Created employee account for {$employee->name}", $employee, ['email' => $employee->email]);

        return to_route('admin.employees.show', $employee)->with('status', __(':name’s account was created. Share the temporary password with them privately; they must choose their own password when they first sign in.', ['name' => $employee->name]));
    }

    /**
     * An employee's profile with their task performance, projects, current
     * work and recent activity.
     */
    public function show(User $employee): View
    {
        Gate::authorize('viewEmployee', $employee);

        $employee = User::query()
            ->withTaskStatistics()
            ->with(['employeeProfile.manager', 'projects' => fn ($projects) => $projects->orderBy('name')])
            ->findOrFail($employee->id);

        return view('admin.employees.show', [
            'employee' => $employee,
            'tasks' => Task::query()->assignedTo($employee)->with('project')->orderByRaw('case when completed_at is null then 0 else 1 end')->byUrgency()->limit(10)->get(),
            'recentActivity' => ActivityLog::query()->where('user_id', $employee->id)->latest('id')->limit(8)->get(),
        ]);
    }

    public function edit(Request $request, User $employee): View
    {
        Gate::authorize('updateEmployee', $employee);

        return view('admin.employees.edit', [
            'employee' => $employee->load('employeeProfile'),
            'departments' => Department::options(),
            'managers' => $this->managerOptions($request->user()),
        ]);
    }

    public function update(UpdateEmployeeRequest $request, User $employee, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($request, $employee): void {
            $employee->fill($request->safe()->only(['name', 'email']))->save();

            $profile = $employee->employeeProfile()->firstOrNew();
            $profile->fill($request->profileDetails());
            $profile->employee_code ??= EmployeeProfile::codeFor($employee);
            $profile->managed_by = $request->validated('manager_id');
            $profile->save();
        });

        $logger->log(AuditEvent::EmployeeUpdated, "Updated employee account of {$employee->name}", $employee);

        return to_route('admin.employees.show', $employee)->with('status', __('Employee details saved.'));
    }

    /**
     * Soft delete the account: the employee can no longer sign in, and their
     * tasks and history stay on record.
     */
    public function destroy(DestroyEmployeeRequest $request, User $employee, ActivityLogger $logger): RedirectResponse
    {
        $employee->delete();

        $logger->log(AuditEvent::EmployeeDeleted, "Deleted employee account of {$employee->name}", $employee, ['email' => $employee->email]);

        return to_route('admin.employees.index')->with('status', __(':name’s account was deleted.', ['name' => $employee->name]));
    }

    /**
     * Active administrators a super administrator can put in charge of an
     * employee; administrators cannot choose.
     *
     * @return array<int, string>
     */
    private function managerOptions(User $user): array
    {
        return $user->isSuperAdmin()
            ? User::query()->admins()->active()->orderBy('name')->pluck('name', 'id')->all()
            : [];
    }
}
