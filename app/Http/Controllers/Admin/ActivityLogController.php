<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ActivityLogController extends Controller
{
    /**
     * The audit log, newest first, filterable by staff member and area and
     * searchable by description.
     */
    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', ActivityLog::class);

        /** @var array{search?: string, user?: string, group?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'user' => ['integer'],
            'group' => [Rule::in(array_keys(AuditEvent::groupOptions()))],
        ])->valid();

        $search = $filters['search'] ?? '';
        $userId = isset($filters['user']) ? (int) $filters['user'] : null;
        $group = $filters['group'] ?? null;

        $entries = ActivityLog::query()
            ->with('user')
            ->when($search !== '', fn (Builder $query) => $query->where('description', 'like', "%{$search}%"))
            ->when($userId, fn (Builder $query, int $userId) => $query->where('user_id', $userId))
            // The group is one of the fixed keys validated above, never free text.
            ->when($group, fn (Builder $query, string $group) => $query->where('event', 'like', $group.'.%'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.activity.index', [
            'entries' => $entries,
            'search' => $search,
            'userId' => $userId,
            'group' => $group,
            'groups' => AuditEvent::groupOptions(),
            'staff' => User::withTrashed()->where('role', '!=', UserRole::User)->orderBy('name')->get(['id', 'name', 'role'])
                ->mapWithKeys(fn (User $user): array => [$user->id => "{$user->name} ({$user->role->label()})"])
                ->all(),
        ]);
    }
}
