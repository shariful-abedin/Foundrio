<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Overriding an administrator's decisions on a project: status, due date and
 * budget, with the reason recorded in the audit log.
 */
class OverrideProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('oversee', $this->route('project')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'due_date' => ['nullable', 'date', ...($project->start_date !== null ? ['after_or_equal:'.$project->start_date->toDateString()] : [])],
            'budget' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'due_date.after_or_equal' => __('The due date cannot be before the project’s start date.'),
        ];
    }

    /**
     * @return array{status: string, due_date: string|null, budget: string|null}
     */
    public function values(): array
    {
        return [
            'status' => (string) $this->validated('status'),
            'due_date' => $this->validated('due_date'),
            'budget' => $this->validated('budget'),
        ];
    }
}
