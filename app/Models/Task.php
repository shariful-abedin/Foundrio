<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * `status`, `created_by`, `project_id` and the workflow timestamps are not
 * mass assignable; they change only through App\Services\TaskWorkflow.
 * `created_by` is the administrator responsible for the task.
 */
#[Fillable(['title', 'description', 'priority', 'start_date', 'deadline'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'start_date' => 'date',
            'deadline' => 'datetime',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'approved_at' => 'datetime',
            'deadline_reminder_sent_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
        ];
    }

    /**
     * Short identifier shown to staff, e.g. "T-0042".
     */
    public function reference(): string
    {
        return 'T-'.str_pad((string) $this->getKey(), 4, '0', STR_PAD_LEFT);
    }

    /**
     * The administrator who assigned the task.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    /**
     * Work updates posted on the task, newest last.
     *
     * @return HasMany<TaskSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    /**
     * @return HasOne<TaskSubmission, $this>
     */
    public function latestSubmission(): HasOne
    {
        return $this->hasOne(TaskSubmission::class)->latestOfMany();
    }

    /**
     * All files attached to the task, including proof-of-work uploads.
     *
     * @return HasMany<TaskAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class);
    }

    /**
     * Reference files supplied by an administrator when briefing the task.
     *
     * @return HasMany<TaskAttachment, $this>
     */
    public function briefAttachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class)->whereNull('task_submission_id');
    }

    /**
     * @return HasMany<TaskComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    /**
     * @return MorphMany<ActivityLog, $this>
     */
    public function activities(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen() && $this->deadline->isPast();
    }

    public function isAssignedTo(User $user): bool
    {
        if ($this->relationLoaded('assignees')) {
            return $this->assignees->contains('id', $user->id);
        }

        return $this->assignees()->whereKey($user->id)->exists();
    }

    /**
     * Whether the administrator is responsible for this task; see managedBy().
     */
    public function isManagedBy(User $administrator): bool
    {
        return static::query()->whereKey($this->getKey())->managedBy($administrator)->exists();
    }

    /**
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function assignedTo(Builder $query, User $user): void
    {
        $query->whereHas('assignees', fn (Builder $assignees) => $assignees->whereKey($user->id));
    }

    /**
     * Tasks an administrator is responsible for: ones they assigned, ones in
     * a project they manage, and ones given to an employee they manage.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function managedBy(Builder $query, User $administrator): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('created_by', $administrator->id)
            ->orWhereHas('project', fn (Builder $project) => $project->where('manager_id', $administrator->id))
            ->orWhereHas('assignees.employeeProfile', fn (Builder $profile) => $profile->where('managed_by', $administrator->id)));
    }

    /**
     * Tasks the given user may see: all of them for a super administrator,
     * the ones they manage for an administrator, and only their own
     * assignments for an employee.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        match (true) {
            $user->isSuperAdmin() => null,
            $user->isAdmin() => $query->managedBy($user),
            $user->isEmployee() => $query->assignedTo($user),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', TaskStatus::openStatuses());
    }

    /**
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function done(Builder $query): void
    {
        $query->whereIn('status', TaskStatus::doneStatuses());
    }

    /**
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->whereIn('status', TaskStatus::openStatuses())->where('deadline', '<', now());
    }

    /**
     * Orders by urgency: nearest deadline first, newest task breaking ties.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function byUrgency(Builder $query): void
    {
        $query->orderBy('deadline')->orderByDesc('id');
    }
}
