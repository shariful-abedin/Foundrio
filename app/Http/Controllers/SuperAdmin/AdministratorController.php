<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdministratorRequest;
use App\Http\Requests\Admin\UpdateAdministratorRequest;
use App\Http\Requests\SuperAdmin\DestroyAdministratorRequest;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use App\Services\SuperAdmin\AdministratorAccounts;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Administrator accounts. The `administrator` route parameter only ever
 * resolves an account with the Administrator role, so Super Admin accounts
 * can never be edited, disabled, reset or deleted here.
 */
class AdministratorController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAnyAdministrators', User::class);

        /** @var array{search?: string, status?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'status' => [Rule::in(['active', 'disabled', 'blocked'])],
        ])->valid();

        $search = $filters['search'] ?? '';
        $status = $filters['status'] ?? null;

        $administrators = User::query()
            ->admins()
            ->withCount(['managedProfiles', 'managedProjects', 'createdTasks'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($status === 'active', fn (Builder $query) => $query->active())
            ->when($status === 'disabled', fn (Builder $query) => $query->where('is_active', false))
            ->when($status === 'blocked', fn (Builder $query) => $query->blocked())
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('super-admin.admins.index', [
            'administrators' => $administrators,
            'search' => $search,
            'status' => $status,
            'totals' => [
                'all' => User::query()->admins()->count(),
                'active' => User::query()->admins()->active()->count(),
                'disabled' => User::query()->admins()->where('is_active', false)->count(),
                'blocked' => User::query()->admins()->blocked()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('createAdministrator', User::class);

        return view('super-admin.admins.create');
    }

    public function store(StoreAdministratorRequest $request, AdministratorAccounts $accounts): RedirectResponse
    {
        /** @var array{name: string, email: string, password: string} $account */
        $account = $request->safe()->only(['name', 'email', 'password']);

        $administrator = $accounts->create($request->user(), $account);

        return to_route('super-admin.admins.show', $administrator)->with('status', __(':name’s account was created. Share the temporary password privately; they must choose their own password when they first sign in.', ['name' => $administrator->name]));
    }

    /**
     * The administrator's employees, projects, performance and recent activity.
     */
    public function show(User $administrator): View
    {
        Gate::authorize('viewAdministrator', $administrator);

        return view('super-admin.admins.show', [
            'administrator' => $administrator->loadCount(['createdTasks', 'managedProfiles', 'managedProjects'])->load('blocker'),
            'employees' => User::query()->managedBy($administrator)->employees()->with('employeeProfile')->withTaskStatistics()->orderBy('name')->get(),
            'projects' => Project::query()->where('manager_id', $administrator->id)->withTaskProgress()->orderBy('name')->get(),
            'recentActivity' => ActivityLog::query()->where('user_id', $administrator->id)->latest('id')->limit(10)->get(),
            'successors' => User::query()->admins()->active()->whereKeyNot($administrator->id)->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function edit(User $administrator): View
    {
        Gate::authorize('updateAdministrator', $administrator);

        return view('super-admin.admins.edit', [
            'administrator' => $administrator,
        ]);
    }

    public function update(UpdateAdministratorRequest $request, User $administrator, AdministratorAccounts $accounts): RedirectResponse
    {
        /** @var array{name: string, email: string} $account */
        $account = $request->safe()->only(['name', 'email']);

        $accounts->update($request->user(), $administrator, $account);

        return to_route('super-admin.admins.show', $administrator)->with('status', __('Administrator details saved.'));
    }

    /**
     * Delete the account; a successor takes over their employees and
     * projects, or they are left unassigned.
     */
    public function destroy(DestroyAdministratorRequest $request, User $administrator, AdministratorAccounts $accounts): RedirectResponse
    {
        $successor = $request->successor();
        $moved = $accounts->delete($request->user(), $administrator, $successor);

        return to_route('super-admin.admins.index')->with('status', __(':name’s account was deleted. :employees employees and :projects projects moved to :successor.', [
            'name' => $administrator->name,
            'employees' => $moved['employees'],
            'projects' => $moved['projects'],
            'successor' => $successor?->name ?? __('no administrator (unassigned)'),
        ]));
    }
}
