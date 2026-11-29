<?php

namespace App\Http\Requests\Admin;

use App\Models\Designation;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Renames a designation or moves it to another department. The designation
 * may keep its own name.
 */
class UpdateDesignationRequest extends StoreDesignationRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('designation')) ?? false;
    }

    protected function uniqueName(): Unique
    {
        /** @var Designation $designation */
        $designation = $this->route('designation');

        return Rule::unique(Designation::class, 'name')->ignore($designation);
    }
}
