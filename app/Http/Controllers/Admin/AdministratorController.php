<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdministratorRequest;
use App\Http\Requests\Admin\UpdateAdministratorRequest;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administrator accounts, managed by super administrators only. There is no
 * way to delete an administrator or change anyone's role from the web.
 */
class AdministratorController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAnyAdministrators', User::class);

        $search = $request->string('search')->limit(100, '')->trim()->toString();

        $administrators = User::query()
            ->admins()
            ->withCount(['managedProfiles', 'managedProjects', 'createdTasks'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.admins.index', [
            'administrators' => $administrators,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('createAdministrator', User::class);

        return view('admin.admins.create');
    }

    /**
     * Create the account with a temporary password the administrator must
     * replace at first sign-in.
     */
    public function store(StoreAdministratorRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $administrator = new User($request->safe()->only(['name', 'email', 'password']));
        $administrator->role = UserRole::Admin;
        $administrator->is_active = true;
        $administrator->password_changed_at = null;
        $administrator->save();

        $logger->log(AuditEvent::AdminCreated, "Created administrator account for {$administrator->name}", $administrator, ['email' => $administrator->email]);

        return to_route('admin.admins.show', $administrator)->with('status', __(':name’s account was created. Share the temporary password with them privately; they must choose their own password when they first sign in.', ['name' => $administrator->name]));
    }

    /**
     * Which employees and projects the administrator manages, and what they
     * have done recently.
     */
    public function show(User $administrator): View
    {
        Gate::authorize('viewAdministrator', $administrator);

        return view('admin.admins.show', [
            'administrator' => $administrator->loadCount('createdTasks'),
            'employees' => User::query()->managedBy($administrator)->employees()->with('employeeProfile')->withTaskStatistics()->orderBy('name')->get(),
            'projects' => Project::query()->where('manager_id', $administrator->id)->withTaskProgress()->orderBy('name')->get(),
            'recentActivity' => ActivityLog::query()->where('user_id', $administrator->id)->latest('id')->paginate(15),
        ]);
    }

    public function edit(User $administrator): View
    {
        Gate::authorize('updateAdministrator', $administrator);

        return view('admin.admins.edit', [
            'administrator' => $administrator,
        ]);
    }

    public function update(UpdateAdministratorRequest $request, User $administrator, ActivityLogger $logger): RedirectResponse
    {
        $administrator->fill($request->safe()->only(['name', 'email']))->save();

        $logger->log(AuditEvent::AdminUpdated, "Updated administrator account of {$administrator->name}", $administrator);

        return to_route('admin.admins.show', $administrator)->with('status', __('Administrator details saved.'));
    }
}
