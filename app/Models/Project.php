<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A company project. The same record can later be published to the website
 * portfolio (`is_published`), which is why it also carries portfolio fields.
 * `manager_id` (the responsible administrator) is not mass assignable; it is
 * only set in administrator-only code paths.
 */
#[Fillable([
    'name', 'slug', 'category', 'status', 'location', 'client', 'summary', 'description',
    'completion_date', 'area_sqft', 'floors', 'architect', 'engineer',
    'is_featured', 'is_published', 'sort_order', 'meta_title', 'meta_description',
    'start_date', 'due_date', 'budget',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ProjectCategory::class,
            'status' => ProjectStatus::class,
            'completion_date' => 'date',
            'start_date' => 'date',
            'due_date' => 'date',
            'budget' => 'decimal:2',
            'approved_at' => 'datetime',
            'area_sqft' => 'integer',
            'floors' => 'integer',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    /**
     * A URL slug for the given name that no other project (including
     * deleted ones) uses yet.
     */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 180, '') ?: 'project';
        $slug = $base;

        for ($suffix = 2; static::withTrashed()->where('slug', $slug)->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }

    /**
     * Short identifier shown to staff, e.g. "P-0007".
     */
    public function reference(): string
    {
        return 'P-'.str_pad((string) $this->getKey(), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Share of the project's tasks that are done, from 0 to 100. A completed
     * project is always 100. Needs the counts added by withTaskProgress().
     */
    public function progress(): int
    {
        if ($this->status === ProjectStatus::Completed) {
            return 100;
        }

        $total = (int) $this->tasks_count;

        return $total === 0 ? 0 : (int) floor(((int) $this->done_tasks_count / $total) * 100);
    }

    /**
     * Whether a Super Admin has signed the project off.
     */
    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function isManagedBy(User $user): bool
    {
        return $this->manager_id !== null && $this->manager_id === $user->id;
    }

    public function mainImageUrl(): ?string
    {
        return $this->main_image_path ? Storage::disk('public')->url($this->main_image_path) : null;
    }

    /**
     * @return HasMany<ProjectImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The administrator responsible for the project.
     *
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id')->withTrashed();
    }

    /**
     * Employees on the project team.
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return HasMany<ProjectUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class);
    }

    /**
     * @return HasMany<FinancialTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    /**
     * The Super Admin who approved the project.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    /**
     * Projects no Super Admin has approved yet, completed ones excepted.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function awaitingApproval(Builder $query): void
    {
        $query->whereNull('approved_at')->where('status', '!=', ProjectStatus::Completed);
    }

    /**
     * Adds `tasks_count` and `done_tasks_count`, which progress() reads.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function withTaskProgress(Builder $query): void
    {
        $query->withCount([
            'tasks',
            'tasks as done_tasks_count' => fn (Builder $tasks) => $tasks->whereIn('status', TaskStatus::doneStatuses()),
        ]);
    }

    /**
     * Projects the given user may see in the admin panel: every project for
     * a super administrator, the ones they are responsible for otherwise.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        if ($user->isAdmin()) {
            $query->where('manager_id', $user->id);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    /**
     * Projects the employee is on the team of or has tasks in.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function involving(Builder $query, User $employee): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereHas('members', fn (Builder $members) => $members->whereKey($employee->id))
            ->orWhereHas('tasks', fn (Builder $tasks) => $tasks->assignedTo($employee)));
    }

    /**
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function ongoing(Builder $query): void
    {
        $query->whereIn('status', ProjectStatus::ongoingStatuses());
    }

    /**
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function featured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    /**
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderByDesc('completion_date')->orderByDesc('id');
    }
}
