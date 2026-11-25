<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateSecurityRulesRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * The security centre: login rules, every staff account's sign-in state with
 * block, unblock and force-logout controls, and recent sign-in problems.
 */
class SecurityController extends Controller
{
    public function index(Request $request, SystemSettings $settings): View
    {
        Gate::authorize('manage-security');

        /** @var array{search?: string, role?: string, status?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'role' => [Rule::in([UserRole::SuperAdmin->value, UserRole::Admin->value, UserRole::Employee->value])],
            'status' => [Rule::in(['blocked', 'disabled', 'temporary_password'])],
        ])->valid();

        $search = $filters['search'] ?? '';
        $role = UserRole::tryFrom($filters['role'] ?? '');
        $status = $filters['status'] ?? null;

        $accounts = User::query()
            ->staff()
            ->with('blocker')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($role, fn (Builder $query, UserRole $role) => $query->where('role', $role))
            ->when($status === 'blocked', fn (Builder $query) => $query->blocked())
            ->when($status === 'disabled', fn (Builder $query) => $query->where('is_active', false))
            ->when($status === 'temporary_password', fn (Builder $query) => $query->whereNull('password_changed_at'))
            ->orderByRaw('case role when ? then 0 when ? then 1 else 2 end', [UserRole::SuperAdmin->value, UserRole::Admin->value])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $since = now()->subDays(7);

        return view('super-admin.security.index', [
            'accounts' => $accounts,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'rules' => [
                'max_failed_attempts' => $settings->maxFailedAttempts(),
                'lockout_minutes' => intdiv($settings->lockoutSeconds(), 60),
            ],
            'stats' => [
                'failed' => ActivityLog::query()->where('event', AuditEvent::LoginFailed)->where('created_at', '>=', $since)->count(),
                'lockouts' => ActivityLog::query()->where('event', AuditEvent::Lockout)->where('created_at', '>=', $since)->count(),
                'blocked' => User::query()->staff()->blocked()->count(),
                'two_factor' => User::query()->staff()->whereNotNull('two_factor_confirmed_at')->count(),
                'staff' => User::query()->staff()->count(),
            ],
            'recentEvents' => ActivityLog::query()
                ->with('user')
                ->whereIn('event',[AuditEvent::LoginFailed, AuditEvent::Lockout, AuditEvent::AccountBlocked, AuditEvent::AccountUnblocked, AuditEvent::SessionsRevoked, AuditEvent::SecurityRulesUpdated, AuditEvent::PasswordReset])
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function updateRules(UpdateSecurityRulesRequest $request, SystemSettings $settings, ActivityLogger $logger): RedirectResponse
    {
        $before = ['max_failed_attempts' => $settings->maxFailedAttempts(), 'lockout_minutes' => intdiv($settings->lockoutSeconds(), 60)];
        $after = ['max_failed_attempts' => (int) $request->validated('max_failed_attempts'), 'lockout_minutes' => (int) $request->validated('lockout_minutes')];

        if ($before === $after) {
            return to_route('super-admin.security.index')->with('status', __('The login rules are unchanged.'));
        }

        $settings->put([
            'security.max_failed_attempts' => $after['max_failed_attempts'],
            'security.lockout_minutes' => $after['lockout_minutes'],
        ], $request->user());

        $logger->log(AuditEvent::SecurityRulesUpdated, 'Changed the login rules', properties: ['from' => $before, 'to' => $after]);

        return to_route('super-admin.security.index')->with('status', __('Login rules saved: :attempts failed attempts lock an address for :minutes minutes.', [
            'attempts' => $after['max_failed_attempts'],
            'minutes' => $after['lockout_minutes'],
        ]));
    }
}
