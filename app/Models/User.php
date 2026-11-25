<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Services\PermissionRegistry;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * `role` and `is_active` are deliberately not mass assignable: they are only
 * changed through explicit assignments in administrator-only code paths.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * The security columns are always present, as in the database, so they
     * can be read on any account instance (including one built in memory).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'blocked_at' => null,
        'blocked_until' => null,
        'blocked_reason' => null,
        'blocked_by' => null,
        'sessions_revoked_at' => null,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'blocked_at' => 'datetime',
            'blocked_until' => 'datetime',
            'sessions_revoked_at' => 'datetime',
        ];
    }

    /**
     * The original Super Admin account (the first one ever created) cannot be
     * deleted, demoted, deactivated or blocked by any code path that goes
     * through the model.
     */
    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->getOriginal('role') !== UserRole::SuperAdmin || ! $user->isOriginalSuperAdmin()) {
                return;
            }

            $isDemoted = $user->isDirty('role') && $user->role !== UserRole::SuperAdmin;
            $isDeactivated = $user->isDirty('is_active') && ! $user->is_active;
            $isBlocked = $user->isDirty('blocked_at') && $user->blocked_at !== null;

            if ($isDemoted || $isDeactivated || $isBlocked) {
                throw new AuthorizationException(__('The original Super Admin account is protected and cannot be demoted, deactivated or blocked.'));
            }
        });

        static::deleting(function (User $user): void {
            if ($user->isOriginalSuperAdmin()) {
                throw new AuthorizationException(__('The original Super Admin account is protected and cannot be deleted.'));
            }
        });
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    /**
     * Whether this is the first Super Admin account ever created (the lowest
     * id, deleted accounts included), which is protected from deletion and
     * privilege removal.
     */
    public function isOriginalSuperAdmin(): bool
    {
        if ($this->getKey() === null || ($this->role !== UserRole::SuperAdmin && $this->getOriginal('role') !== UserRole::SuperAdmin)) {
            return false;
        }

        return (int) static::withTrashed()->where('role', UserRole::SuperAdmin)->min('id') === (int) $this->getKey();
    }

    /**
     * Whether a Super Admin has blocked the account and the block has not
     * expired yet.
     */
    public function isBlocked(): bool
    {
        return $this->blocked_at !== null && ($this->blocked_until === null || $this->blocked_until->isFuture());
    }

    /**
     * Whether the role-level permission is granted to this user. Super
     * administrators always have every permission.
     */
    public function hasPermission(Permission $permission): bool
    {
        return app(PermissionRegistry::class)->allows($this, $permission);
    }

    /**
     * Strictly the Administrator role; see hasAdministrativeRole() for
     * administrators and super administrators together.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Super administrators and administrators, who manage employees,
     * projects and tasks.
     */
    public function hasAdministrativeRole(): bool
    {
        return $this->role->isAdministrative();
    }

    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function isEmployee(): bool
    {
        return $this->role === UserRole::Employee;
    }

    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Accounts created by an administrator must set their own password
     * before using the application.
     */
    public function mustChangePassword(): bool
    {
        return $this->password_changed_at === null;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Share of assigned tasks that are done, as a whole percentage, or null
     * when nothing is assigned. Needs withTaskStatistics().
     */
    public function completionRate(): ?int
    {
        $assigned = (int) $this->assigned_tasks_count;

        return $assigned === 0 ? null : (int) round(((int) $this->done_tasks_count / $assigned) * 100);
    }

    /**
     * Share of done tasks finished by their deadline, as a whole percentage,
     * or null when nothing is done yet. Needs withTaskStatistics().
     */
    public function onTimeRate(): ?int
    {
        $done = (int) $this->done_tasks_count;

        return $done === 0 ? null : (int) round(((int) $this->on_time_tasks_count / $done) * 100);
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }

    /**
     * @return HasOne<EmployeeProfile, $this>
     */
    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    /**
     * Profiles of the employees this administrator manages.
     *
     * @return HasMany<EmployeeProfile, $this>
     */
    public function managedProfiles(): HasMany
    {
        return $this->hasMany(EmployeeProfile::class, 'managed_by');
    }

    /**
     * Projects this administrator is responsible for.
     *
     * @return HasMany<Project, $this>
     */
    public function managedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'manager_id');
    }

    /**
     * Projects whose team this employee belongs to.
     *
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    /**
     * Tasks this user has been assigned to.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function assignedTasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class)
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    /**
     * Tasks this user (an administrator) created.
     *
     * @return HasMany<Task, $this>
     */
    public function createdTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'created_by');
    }

    /**
     * @return HasMany<TaskSubmission, $this>
     */
    public function taskSubmissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    /**
     * @return HasMany<TaskComment, $this>
     */
    public function taskComments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * The Super Admin who blocked the account.
     *
     * @return BelongsTo<User, $this>
     */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by')->withTrashed();
    }

    /**
     * Accounts under a block that has not expired.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function blocked(Builder $query): void
    {
        $query->whereNotNull('blocked_at')
            ->where(fn (Builder $query) => $query->whereNull('blocked_until')->orWhere('blocked_until', '>', now()));
    }

    /**
     * Company staff: super administrators, administrators and employees.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function staff(Builder $query): void
    {
        $query->whereIn('role', [UserRole::SuperAdmin, UserRole::Admin, UserRole::Employee]);
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function superAdmins(Builder $query): void
    {
        $query->where('role', UserRole::SuperAdmin);
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function admins(Builder $query): void
    {
        $query->where('role', UserRole::Admin);
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function employees(Builder $query): void
    {
        $query->where('role', UserRole::Employee);
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Adds the task counts that completionRate() and onTimeRate() read, and
     * the open and overdue counts shown beside them.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function withTaskStatistics(Builder $query): void
    {
        $query->withCount([
            'assignedTasks as assigned_tasks_count',
            'assignedTasks as done_tasks_count' => fn (Builder $tasks) => $tasks->done(),
            'assignedTasks as open_tasks_count' => fn (Builder $tasks) => $tasks->open(),
            'assignedTasks as overdue_tasks_count' => fn (Builder $tasks) => $tasks->overdue(),
            'assignedTasks as on_time_tasks_count' => fn (Builder $tasks) => $tasks->done()->whereColumn('completed_at', '<=', 'deadline'),
        ]);
    }

    /**
     * Employees whose profile names the given administrator as their manager.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function managedBy(Builder $query, User $administrator): void
    {
        $query->whereHas('employeeProfile', fn (Builder $profile) => $profile->where('managed_by', $administrator->id));
    }

    /**
     * Employees the given user may manage: all of them for a super
     * administrator, only their own for an administrator, none otherwise.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function manageableBy(Builder $query, User $user): void
    {
        $query->employees();

        if ($user->isSuperAdmin()) {
            return;
        }

        if ($user->isAdmin()) {
            $query->managedBy($user);

            return;
        }

        $query->whereRaw('1 = 0');
    }
}
