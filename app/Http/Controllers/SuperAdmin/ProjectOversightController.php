<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\CloseProjectRequest;
use App\Http\Requests\SuperAdmin\OverrideProjectRequest;
use App\Http\Requests\SuperAdmin\ReassignProjectRequest;
use App\Models\Project;
use App\Services\SuperAdmin\ProjectOversight;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Approve, reassign, override and close projects. Each action is written to
 * the audit log with the reason given.
 */
class ProjectOversightController extends Controller
{
    public function approve(Request $request, Project $project, ProjectOversight $oversight): RedirectResponse
    {
        Gate::authorize('oversee', $project);

        $approved = $oversight->approve($request->user(), $project);

        return to_route('super-admin.projects.show', $project)->with('status', $approved
            ? __('Project :reference approved.', ['reference' => $project->reference()])
            : __('This project was already approved.'));
    }

    public function reassign(ReassignProjectRequest $request, Project $project, ProjectOversight $oversight): RedirectResponse
    {
        $manager = $request->manager();
        $changed = $oversight->reassign($request->user(), $project, $manager, (string) $request->validated('reason'));

        return to_route('super-admin.projects.show', $project)->with('status', $changed
            ? __('The project is now managed by :name.', ['name' => $manager?->name ?? __('no administrator')])
            : __('Nothing changed: that administrator already manages the project.'));
    }

    public function override(OverrideProjectRequest $request, Project $project, ProjectOversight $oversight): RedirectResponse
    {
        $changes = $oversight->override($request->user(), $project, $request->values(), (string) $request->validated('reason'));

        return to_route('super-admin.projects.show', $project)->with('status', $changes === []
            ? __('Nothing changed.')
            : __('Override saved: :fields updated.', ['fields' => implode(', ', array_map(fn (string $field): string => str_replace('_', ' ', $field), array_keys($changes)))]));
    }

    public function close(CloseProjectRequest $request, Project $project, ProjectOversight $oversight): RedirectResponse
    {
        if ($project->status === ProjectStatus::Completed) {
            return to_route('super-admin.projects.show', $project)->withErrors(['reason' => __('This project is already completed.')]);
        }

        $oversight->close($request->user(), $project, (string) $request->validated('reason'));

        return to_route('super-admin.projects.show', $project)->with('status', __('Project :reference closed.', ['reference' => $project->reference()]));
    }
}
