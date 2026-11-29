<?php

namespace App\Http\Requests\Admin;

use App\Actions\Fortify\PasswordValidationRules;
use App\Enums\Department;
use App\Enums\UserRole;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Creates an employee account with a temporary password that the employee
 * must replace at first sign-in. Only a super administrator chooses the
 * managing administrator; an administrator always manages the employees they
 * create, so the field is refused if they send it.
 */
class StoreEmployeeRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::inspect('createEmployee', User::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            ...$this->profileRules(),
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function profileRules(): array
    {
        return [
            'designation' => ['required', 'string', 'max:100', Rule::in($this->allowedDesignations())],
            'department' => ['required', Rule::enum(Department::class)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'joined_on' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'manager_id' => $this->user()?->isSuperAdmin()
                ? ['nullable', 'integer', Rule::exists(User::class, 'id')->where('role', UserRole::Admin->value)->where('is_active', true)->whereNull('deleted_at')]
                : ['prohibited'],
        ];
    }

    /**
     * The titles the designation dropdown may send: every managed designation.
     *
     * @return list<string>
     */
    protected function allowedDesignations(): array
    {
        return Designation::names();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('An account with this email address already exists.'),
            'designation.in' => __('Choose a designation from the list.'),
            'phone.regex' => __('Use only digits, spaces and the characters + ( ) -.'),
            'manager_id.exists' => __('Choose an active administrator.'),
            'manager_id.prohibited' => __('Employees you create are always managed by you.'),
        ];
    }

    /**
     * The account fields to store, including the temporary password.
     *
     * @return array{name: string, email: string, password: string}
     */
    public function accountDetails(): array
    {
        /** @var array{name: string, email: string, password: string} */
        return $this->safe()->only(['name', 'email', 'password']);
    }

    /**
     * The profile fields that may be mass assigned.
     *
     * @return array<string, mixed>
     */
    public function profileDetails(): array
    {
        return $this->safe()->only(['designation', 'department', 'phone', 'joined_on', 'address']);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
        }
    }
}
