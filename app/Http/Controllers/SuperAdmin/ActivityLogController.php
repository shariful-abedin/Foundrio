<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * The append-only audit trail: who did what, to what, when and from where.
 */
class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ActivityLog::class);

        /** @var array{search?: string, user?: string, group?: string, from?: string, to?: string, sensitive?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'user' => ['integer'],
            'group' => [Rule::in(array_keys(AuditEvent::allGroupOptions()))],
            'from' => ['date_format:Y-m-d'],
            'to' => ['date_format:Y-m-d'],
            'sensitive' => [Rule::in(['1'])],
        ])->valid();

        $search = $filters['search'] ?? '';
        $userId = isset($filters['user']) ? (int) $filters['user'] : null;
        $group = $filters['group'] ?? null;
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $sensitiveOnly = isset($filters['sensitive']);

        $sensitiveEvents = array_values(array_filter(AuditEvent::cases(), fn (AuditEvent $event): bool => $event->isSensitive()));

        $entries = ActivityLog::query()
            ->with('user')
            ->when($search !== '', fn (Builder $query) => $query->where('description', 'like', "%{$search}%"))
            ->when($userId, fn (Builder $query, int $userId) => $query->where('user_id', $userId))
            // The group is one of the fixed keys validated above, never free text.
            ->when($group, fn (Builder $query, string $group) => $query->where('event', 'like', $group.'.%'))
            ->when($from, fn (Builder $query, string $from) => $query->where('created_at', '>=', $from.' 00:00:00'))
            ->when($to, fn (Builder $query, string $to) => $query->where('created_at', '<=', $to.' 23:59:59'))
            ->when($sensitiveOnly, fn (Builder $query) => $query->whereIn('event', $sensitiveEvents))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('super-admin.activity.index', [
            'entries' => $entries,
            'search' => $search,
            'userId' => $userId,
            'group' => $group,
            'from' => $from,
            'to' => $to,
            'sensitiveOnly' => $sensitiveOnly,
            'groups' => AuditEvent::allGroupOptions(),
            'staff' => User::withTrashed()->staff()->orderBy('name')->get(['id', 'name', 'role'])
                ->mapWithKeys(fn (User $user): array => [$user->id => "{$user->name} ({$user->role->label()})"])
                ->all(),
            'todayCount' => ActivityLog::query()->where('created_at', '>=', now()->startOfDay())->count(),
            'sensitiveCount' => ActivityLog::query()->whereIn('event', $sensitiveEvents)->where('created_at', '>=', now()->subDays(30))->count(),
        ]);
    }

    /**
     * One entry with everything recorded about it, including the changes.
     */
    public function show(ActivityLog $activityLog): View
    {
        Gate::authorize('viewAny', ActivityLog::class);

        return view('super-admin.activity.show', [
            'entry' => $activityLog->load('user'),
        ]);
    }
}
