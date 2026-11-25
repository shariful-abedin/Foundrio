<?php

namespace App\Services\SuperAdmin;

use App\Enums\AuditEvent;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;

/**
 * Super Admin oversight of company projects: approve, reassign, override an
 * administrator's decisions and close. Each action is recorded in the audit
 * log with what changed and why.
 *
 * Callers authorize the actor (ProjectPolicy::oversee) and validate input.
 */
class ProjectOversight
{
    public function __construct(private ActivityLogger $logger) {}

    /**
     * Sign the project off. Returns false when it was already approved.
     */
    public function approve(User $actor, Project $project, ?string $note = null): bool
    {
        if ($project->isApproved()) {
            return false;
        }

        $project->approved_at = now();
        $project->approved_by = $actor->id;
        $project->save();

        $this->logger->log(AuditEvent::ProjectApproved, "Approved project {$project->reference()} “{$project->name}”", $project, array_filter(['note' => $note]), $actor);

        return true;
    }

    /**
     * Put another administrator (or nobody) in charge of the project.
     */
    public function reassign(User $actor, Project $project, ?User $manager, string $reason): bool
    {
        if ($project->manager_id === $manager?->id) {
            return false;
        }

        $previous = $project->manager;

        $project->manager_id = $manager?->id;
        $project->updated_by = $actor->id;
        $project->save();

        $this->logger->log(AuditEvent::ProjectReassigned, "Reassigned project {$project->reference()} to ".($manager?->name ?? 'no administrator'), $project, [
            'from' => $previous?->name,
            'to' => $manager?->name,
            'reason' => $reason,
        ], $actor);

        return true;
    }

    /**
     * Override the project's status, due date or budget, whatever its
     * administrator decided. Returns the changes made.
     *
     * @param  array{status: ProjectStatus|string, due_date: string|null, budget: string|float|null}  $values
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public function override(User $actor, Project $project, array $values, string $reason): array
    {
        $before = [
            'status' => $project->status->label(),
            'due_date' => $project->due_date?->toDateString(),
            'budget' => $project->budget,
        ];

        $project->fill([
            'status' => $values['status'],
            'due_date' => $values['due_date'],
            'budget' => $values['budget'],
        ]);

        if (! $project->isDirty(['status', 'due_date', 'budget'])) {
            return [];
        }

        $project->updated_by = $actor->id;
        $this->recordCompletion($project);
        $project->save();

        $after = [
            'status' => $project->status->label(),
            'due_date' => $project->due_date?->toDateString(),
            'budget' => $project->budget,
        ];

        $changes = [];

        foreach ($before as $field => $from) {
            if ((string) $from !== (string) $after[$field]) {
                $changes[$field] = ['from' => $from, 'to' => $after[$field]];
            }
        }

        $this->logger->log(AuditEvent::ProjectOverridden, "Overrode decisions on project {$project->reference()}", $project, [
            'changes' => $changes,
            'reason' => $reason,
        ], $actor);

        return $changes;
    }

    /**
     * Close the project: mark it completed and leave a closing note on its
     * timeline that the team can read.
     */
    public function close(User $actor, Project $project, string $reason): void
    {
        DB::transaction(function () use ($actor, $project, $reason): void {
            $project->status = ProjectStatus::Completed;
            $project->updated_by = $actor->id;
            $this->recordCompletion($project);
            $project->save();

            $note = new ProjectUpdate(['body' => "Project closed by {$actor->name} (Super Admin). Reason: {$reason}"]);
            $note->user_id = $actor->id;
            $project->updates()->save($note);
        });

        $this->logger->log(AuditEvent::ProjectClosed, "Closed project {$project->reference()} “{$project->name}”", $project, ['reason' => $reason], $actor);
    }

    private function recordCompletion(Project $project): void
    {
        if ($project->status === ProjectStatus::Completed && $project->completion_date === null) {
            $project->completion_date = now();
        }
    }
}
