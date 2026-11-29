<?php

namespace App\Http\Requests\Admin;

use App\Models\Designation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Deleting needs an explicit confirmation, and is refused while any
 * employee still holds the title, so nobody is left with a title the list
 * no longer knows.
 */
class DestroyDesignationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('delete', $this->route('designation')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'confirm_deletion' => ['accepted'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Designation $designation */
                $designation = $this->route('designation');
                $holders = $designation->employeeProfiles()->count();

                if ($holders > 0) {
                    $validator->errors()->add('designation', trans_choice(
                        '{1} :count employee still holds this designation. Give them another one first.|[2,*] :count employees still hold this designation. Give them another one first.',
                        $holders,
                    ));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirm_deletion.accepted' => __('Tick the box to confirm that you want to delete this designation.'),
        ];
    }
}
