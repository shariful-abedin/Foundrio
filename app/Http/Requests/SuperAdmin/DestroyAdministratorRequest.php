<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Deleting an administrator: an optional successor (another active
 * administrator) takes over their employees and projects, and the deletion
 * must be confirmed explicitly in the request.
 */
class DestroyAdministratorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('deleteAdministrator', $this->route('administrator')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $administrator */
        $administrator = $this->route('administrator');

        return [
            'successor_id' => [
                'nullable', 'integer',
                Rule::exists(User::class, 'id')->where('role', UserRole::Admin->value)->where('is_active', true)->whereNull('deleted_at'),
                Rule::notIn([$administrator->id]),
            ],
            'confirm_deletion' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'successor_id.exists' => __('Choose another active administrator.'),
            'successor_id.not_in' => __('Choose an administrator other than the one being deleted.'),
            'confirm_deletion.accepted' => __('Tick the box to confirm that you want to delete this administrator.'),
        ];
    }

    public function successor(): ?User
    {
        $id = $this->validated('successor_id');

        return $id === null ? null : User::query()->admins()->find($id);
    }
}
