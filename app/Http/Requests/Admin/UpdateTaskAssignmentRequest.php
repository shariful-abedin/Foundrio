<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Validation\Rule;

/**
 * Replaces who a task is assigned to and when it is due, leaving the rest of
 * the task as it is. The assignee and deadline rules, and the authorization,
 * are those of editing the whole task.
 */
class UpdateTaskAssignmentRequest extends UpdateTaskRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->assigneeRules(),
            'deadline' => ['required', 'date', ...$this->deadlineRules()],
        ];
    }

    /**
     * The start date is not part of this request, so the deadline is checked
     * against the task's own.
     *
     * @return list<string|ValidationRule|ConditionalRules>
     */
    protected function deadlineRules(): array
    {
        $startDate = $this->task()->start_date?->toDateString();

        return [
            Rule::when($this->deadlineChanged(), ['after_or_equal:today']),
            Rule::when($startDate !== null, ['after_or_equal:'.$startDate]),
        ];
    }
}
