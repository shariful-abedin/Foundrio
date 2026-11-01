<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectUpdateRequest;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class ProjectUpdateController extends Controller
{
    /**
     * Post a progress note on a project.
     */
    public function __invoke(StoreProjectUpdateRequest $request, Project $project, ActivityLogger $logger): RedirectResponse
    {
        $update = new ProjectUpdate($request->safe()->only(['body']));
        $update->project()->associate($project);
        $update->user_id = $request->user()->id;
        $update->save();

        $logger->log(AuditEvent::ProjectUpdatePosted, "Posted an update on project {$project->reference()}", $project, ['update_id' => $update->id]);

        return redirect()->to(route('admin.projects.show', $project).'#updates')->with('status', __('Update posted.'));
    }
}
