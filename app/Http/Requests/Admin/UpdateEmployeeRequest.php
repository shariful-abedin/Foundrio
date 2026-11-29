<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Edits an employee's account and staff profile. The role and the password
 * cannot be changed here.
 */
class UpdateEmployeeRequest extends StoreEmployeeRequest
{
    /**
     * Determine if the user is authorized to make this request. The policy's
     * response is returned as is, so another administrator's employee stays
     * a 404 rather than a 403.
     */
    public function authorize(): Response
    {
        return Gate::inspect('updateEmployee', $this->route('employee'));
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique(User::class)->ignore($employee)],
            ...$this->profileRules(),
        ];
    }

    /**
     * Every managed designation plus the employee's current title, so a
     * title that is not on the list (e.g. "Employee", given automatically on
     * a transfer) can be kept while other details change.
     *
     * @return list<string>
     */
    protected function allowedDesignations(): array
    {
        /** @var User $employee */
        $employee = $this->route('employee');
        $current = $employee->employeeProfile?->designation;

        return array_values(array_unique([...parent::allowedDesignations(), ...($current !== null ? [$current] : [])]));
    }

    /**
     * The account fields to store. The password is left as it is.
     *
     * @return array{name: string, email: string}
     */
    public function accountDetails(): array
    {
        /** @var array{name: string, email: string} */
        return $this->safe()->only(['name', 'email']);
    }
}
