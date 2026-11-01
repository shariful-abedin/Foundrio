<?php

namespace App\Http\Requests\Admin;

use App\Enums\TaskPriority;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Validation\Rule;

/**
 * Validates a task. The assignee must be an active employee the signed-in
 * user manages, and the project one they are allowed to see. A new task
 * cannot be due in the past.
 */
class StoreTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request. The policy's
     * response is returned as is, so a record the user may not see stays a
     * 404 rather than a 403.
     */
    public function authorize(): Response
    {
        return Gate::inspect('create', Task::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'project_id' => ['nullable', 'integer', Rule::in($this->visibleProjectIds())],
            'assignee_id' => ['required', 'integer', Rule::in($this->assignableEmployeeIds())],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'start_date' => ['nullable', 'date'],
            'deadline' => ['required', 'date', ...$this->deadlineRules()],
        ];
    }

    /**
     * @return list<string|ValidationRule|ConditionalRules>
     */
    protected function deadlineRules(): array
    {
        return [
            'after_or_equal:today',
            Rule::when($this->filled('start_date'), ['after_or_equal:start_date']),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'project_id.in' => __('Choose one of your projects.'),
            'assignee_id.required' => __('Choose the employee to assign the task to.'),
            'assignee_id.in' => __('Choose one of your active employees.'),
            'deadline.after_or_equal' => __('The deadline cannot be in the past or before the start date.'),
        ];
    }

    /**
     * The task fields to store. The deadline is the end of the chosen day.
     *
     * @return array{title: string, description: string, priority: string, start_date: ?string, deadline: Carbon}
     */
    public function taskDetails(): array
    {
        return [
            'title' => $this->validated('title'),
            'description' => $this->validated('description'),
            'priority' => $this->validated('priority'),
            'start_date' => $this->validated('start_date'),
            'deadline' => Carbon::parse($this->validated('deadline'))->endOfDay(),
        ];
    }

    public function assignee(): User
    {
        return User::query()->findOrFail($this->integer('assignee_id'));
    }

    public function project(): ?Project
    {
        return $this->filled('project_id') ? Project::query()->findOrFail($this->integer('project_id')) : null;
    }

    /**
     * @return list<int>
     */
    protected function visibleProjectIds(): array
    {
        /** @var User $user */
        $user = $this->user();

        return Project::query()->visibleTo($user)->pluck('id')->all();
    }

    /**
     * @return list<int>
     */
    protected function assignableEmployeeIds(): array
    {
        /** @var User $user */
        $user = $this->user();

        return User::query()->manageableBy($user)->active()->pluck('id')->all();
    }
}
