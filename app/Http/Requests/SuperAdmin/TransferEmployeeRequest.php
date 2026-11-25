<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\Department;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Moving an employee to another administrator and/or department, with the
 * reason recorded in the audit log.
 */
class TransferEmployeeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('transferEmployee', $this->route('employee')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $employee */
        $employee = $this->route('employee');

        return [
            'manager_id' => ['nullable', 'integer', Rule::exists(User::class, 'id')->where('role', UserRole::Admin->value)->where('is_active', true)->whereNull('deleted_at')],
            // An employee without a staff profile yet needs a department.
            'department' => [$employee->employeeProfile()->exists() ? 'nullable' : 'required', Rule::enum(Department::class)],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'manager_id.exists' => __('Choose an active administrator.'),
        ];
    }

    public function manager(): ?User
    {
        $id = $this->validated('manager_id');

        return $id === null ? null : User::query()->admins()->find($id);
    }

    public function department(): ?Department
    {
        return Department::tryFrom((string) $this->validated('department'));
    }
}
