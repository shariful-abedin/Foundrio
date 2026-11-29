<?php

namespace App\Http\Requests\Admin;

use App\Enums\Department;
use App\Models\Designation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Adds a job title to the designation list.
 */
class StoreDesignationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Designation::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', $this->uniqueName()],
            'department' => ['required', Rule::enum(Department::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => __('This designation already exists.'),
        ];
    }

    /**
     * The validated title and department.
     *
     * @return array{name: string, department: Department}
     */
    public function designation(): array
    {
        return [
            'name' => (string) $this->validated('name'),
            'department' => Department::from((string) $this->validated('department')),
        ];
    }

    protected function uniqueName(): Unique
    {
        return Rule::unique(Designation::class, 'name');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            // One space between words, none around the title.
            $this->merge(['name' => preg_replace('/\s+/u', ' ', trim((string) $this->input('name')))]);
        }
    }
}
