<?php

namespace App\Http\Requests\Admin;

use App\Models\Task;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Validation\Rule;

/**
 * Like creating a task, except an existing deadline may already have passed
 * and can be kept, and the task's current project and assignee stay valid
 * even when a super administrator chose them from outside the editor's own.
 */
class UpdateTaskRequest extends StoreTaskRequest
{
    /**
     * Determine if the user is authorized to make this request. The policy's
     * response is returned as is, so a record the user may not see stays a
     * 404 rather than a 403.
     */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('task'));
    }

    /**
     * @return list<string|ValidationRule|ConditionalRules>
     */
    protected function deadlineRules(): array
    {
        return [
            Rule::when($this->filled('start_date'), ['after_or_equal:start_date']),
        ];
    }

    /**
     * @return list<int>
     */
    protected function visibleProjectIds(): array
    {
        return array_values(array_filter([...parent::visibleProjectIds(), $this->task()->project_id]));
    }

    /**
     * @return list<int>
     */
    protected function assignableEmployeeIds(): array
    {
        return [...parent::assignableEmployeeIds(), ...$this->task()->assignees()->pluck('users.id')->all()];
    }

    private function task(): Task
    {
        /** @var Task */
        return $this->route('task');
    }
}
