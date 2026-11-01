<?php

namespace App\Http\Requests\Admin;

use App\Models\Project;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Like creating a project, except current team members stay valid even when
 * a super administrator added them from outside the editor's own employees.
 */
class UpdateProjectRequest extends StoreProjectRequest
{
    /**
     * Determine if the user is authorized to make this request. The policy's
     * response is returned as is, so a record the user may not see stays a
     * 404 rather than a 403.
     */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('project'));
    }

    /**
     * @return list<int>
     */
    protected function assignableEmployeeIds(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [...parent::assignableEmployeeIds(), ...$project->members()->pluck('users.id')->all()];
    }
}
