<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Department;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyEmployeeRequest;
use App\Http\Requests\Admin\StoreEmployeeRequest;
use App\Http\Requests\Admin\UpdateEmployeeRequest;
use App\Models\ActivityLog;
use App\Models\Designation;
use App\Models\Task;
use App\Models\User;
use App\Services\EmployeeAccounts;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Every employee in the company. Hiring, editing, (de)activating and
 * removing go through App\Services\EmployeeAccounts and the same validated
 * requests as the admin panel, so the rules are identical; a Super Admin is
 * simply not limited to one administrator's team and can override their
 * decisions.
 */
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAnyEmployees', User::class);

        /** @var array{search?: string, department?: string, status?: string, manager?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'department' => [Rule::enum(Department::class)],
            'status' => [Rule::in(['active', 'inactive', 'blocked'])],
            'manager' => ['regex:/^(none|[0-9]+)$/'],
        ])->valid();

        $search = $filters['search'] ?? '';
        $department = Department::tryFrom($filters['department'] ?? '');
        $status = $filters['status'] ?? null;
        $manager = $filters['manager'] ?? null;

        $employees = User::query()
            ->employees()
            ->with('employeeProfile.manager')
            ->withTaskStatistics()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhereHas('employeeProfile', fn (Builder $profile) => $profile->where('employee_code', 'like', "%{$search}%"))))
            ->when($department, fn (Builder $query, Department $department) => $query->whereHas('employeeProfile', fn (Builder $profile) => $profile->where('department', $department)))
            ->when($status === 'active', fn (Builder $query) => $query->active())
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->when($status === 'blocked', fn (Builder $query) => $query->blocked())
            ->when($manager === 'none', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereDoesntHave('employeeProfile')
                ->orWhereHas('employeeProfile', fn (Builder $profile) => $profile->whereNull('managed_by'))))
            ->when($manager !== null && $manager !== 'none', fn (Builder $query) => $query->whereHas('employeeProfile', fn (Builder $profile) => $profile->where('managed_by', (int) $manager)))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('super-admin.employees.index', [
            'employees' => $employees,
            'search' => $search,
            'department' => $department,
            'status' => $status,
            'manager' => $manager,
            'departments' => Department::options(),
            'managers' => ['none' => 'No administrator'] + User::query()->admins()->orderBy('name')->pluck('name', 'id')->all(),
            'totals' => [
                'all' => User::query()->employees()->count(),
                'active' => User::query()->employees()->active()->count(),
                'unassigned' => User::query()->employees()->where(fn (Builder $query) => $query
                    ->whereDoesntHave('employeeProfile')
                    ->orWhereHas('employeeProfile', fn (Builder $profile) => $profile->whereNull('managed_by')))->count(),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('createEmployee', User::class);

        return view('super-admin.employees.create', [
            'departments' => Department::options(),
            'designations' => Designation::groupedOptions(),
            'managers' => $this->managerOptions(),
        ]);
    }

    /**
     * Hire: create the account with a temporary password the employee must
     * replace at first sign-in, under the chosen administrator.
     */
    public function store(StoreEmployeeRequest $request, EmployeeAccounts $accounts): RedirectResponse
    {
        $employee = $accounts->create($request->user(), $request->accountDetails(), $request->profileDetails(), $request->validated('manager_id'));

        return to_route('super-admin.employees.show', $employee)->with('status', __(':name’s account was created. Share the temporary password privately; they must choose their own password when they first sign in.', ['name' => $employee->name]));
    }

    public function show(User $employee): View
    {
        Gate::authorize('viewEmployee', $employee);

        $employee = User::query()
            ->withTaskStatistics()
            ->with(['employeeProfile.manager', 'blocker', 'projects' => fn ($projects) => $projects->orderBy('name')])
            ->findOrFail($employee->id);

        return view('super-admin.employees.show', [
            'employee' => $employee,
            'tasks' => Task::query()->assignedTo($employee)->with('project')->orderByRaw('case when completed_at is null then 0 else 1 end')->byUrgency()->limit(10)->get(),
            'recentActivity' => ActivityLog::query()->where('user_id', $employee->id)->latest('id')->limit(8)->get(),
            'departments' => Department::options(),
            'managers' => $this->managerOptions(),
        ]);
    }

    public function edit(User $employee): View
    {
        Gate::authorize('updateEmployee', $employee);

        return view('super-admin.employees.edit', [
            'employee' => $employee->load('employeeProfile'),
            'departments' => Department::options(),
            'designations' => Designation::groupedOptions($employee->employeeProfile?->designation),
            'managers' => $this->managerOptions(),
        ]);
    }

    /**
     * Edit the employee's details, whatever their administrator decided.
     */
    public function update(UpdateEmployeeRequest $request, User $employee, EmployeeAccounts $accounts): RedirectResponse
    {
        $accounts->update($request->user(), $employee, $request->accountDetails(), $request->profileDetails(), $request->validated('manager_id'));

        return to_route('super-admin.employees.show', $employee)->with('status', __('Employee details saved.'));
    }

    /**
     * Remove (soft delete) the account; tasks and history stay on record.
     */
    public function destroy(DestroyEmployeeRequest $request, User $employee, EmployeeAccounts $accounts): RedirectResponse
    {
        $accounts->delete($request->user(), $employee);

        return to_route('super-admin.employees.index')->with('status', __(':name’s account was removed.', ['name' => $employee->name]));
    }

    /**
     * @return array<int, string>
     */
    private function managerOptions(): array
    {
        return User::query()->admins()->active()->orderBy('name')->pluck('name', 'id')->all();
    }
}
