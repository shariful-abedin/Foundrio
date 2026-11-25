<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\Permission;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The permission matrix: for each manageable role, the permissions that stay
 * granted. Only permissions that belong to the role are accepted.
 */
class UpdatePermissionsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-permissions') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $roles = array_map(fn (UserRole $role): string => $role->value, Permission::manageableRoles());
        $rules = ['permissions' => ['nullable', 'array:'.implode(',', $roles)]];

        foreach (Permission::manageableRoles() as $role) {
            $rules["permissions.{$role->value}"] = ['nullable', 'array'];
            $rules["permissions.{$role->value}.*"] = ['string', 'distinct', Rule::in(array_map(fn (Permission $permission): string => $permission->value, Permission::forRole($role)))];
        }

        return $rules;
    }

    /**
     * @return array<string, list<string>>
     */
    public function grantedPermissions(): array
    {
        /** @var array<string, list<string>> */
        return $this->validated('permissions') ?? [];
    }
}
