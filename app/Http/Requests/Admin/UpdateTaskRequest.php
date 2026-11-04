<?php

namespace App\Http\Requests\Admin;

use App\Models\Task;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Validation\Rule;

/**
 * Like creating a task, except a deadline that has already passed can be
 * kept (but not newly set), and the task's current project and assignees
 * stay valid even when they are outside the editor's own, such as an
 * employee deactivated since. New assignees must still be active.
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
            Rule::when($this->deadlineChanged(), ['after_or_equal:today']),
            Rule::when($this->filled('start_date'), ['after_or_equal:start_date']),
        ];
    }

    protected function deadlineChanged(): bool
    {
        return $this->input('deadline') !== $this->task()->deadline->toDateString();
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

    protected function task(): Task
    {
        /** @var Task */
        return $this->route('task');
    }
}
