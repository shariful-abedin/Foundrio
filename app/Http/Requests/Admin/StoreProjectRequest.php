<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates a project and its team. Team members must be active employees
 * the signed-in user manages. Only a super administrator chooses the
 * responsible administrator; an administrator is always responsible for the
 * projects they create, so the field is refused if they send it.
 */
class StoreProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request. The policy's
     * response is returned as is, so a record the user may not see stays a
     * 404 rather than a 403.
     */
    public function authorize(): Response
    {
        return Gate::inspect('create', Project::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'client' => ['nullable', 'string', 'max:180'],
            'category' => ['required', Rule::enum(ProjectCategory::class)],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'location' => ['required', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:10000'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', Rule::when($this->filled('start_date'), ['after_or_equal:start_date'])],
            'budget' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'manager_id' => $this->user()?->isSuperAdmin()
                ? ['nullable', 'integer', Rule::exists(User::class, 'id')->where('role', UserRole::Admin->value)->where('is_active', true)->whereNull('deleted_at')]
                : ['prohibited'],
            'member_ids' => ['nullable', 'array', 'max:50'],
            'member_ids.*' => ['integer', 'distinct', Rule::in($this->assignableEmployeeIds())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'due_date.after_or_equal' => __('The due date cannot be before the start date.'),
            'manager_id.exists' => __('Choose an active administrator.'),
            'manager_id.prohibited' => __('Projects you create are always managed by you.'),
            'member_ids.*.in' => __('Choose team members from your own active employees.'),
        ];
    }

    /**
     * The project fields that may be mass assigned.
     *
     * @return array<string, mixed>
     */
    public function projectDetails(): array
    {
        return $this->safe()->only(['name', 'client', 'category', 'status', 'location', 'summary', 'description', 'start_date', 'due_date', 'budget']);
    }

    /**
     * @return list<int>
     */
    public function memberIds(): array
    {
        return array_map('intval', $this->validated('member_ids') ?? []);
    }

    /**
     * @return list<int>
     */
    protected function assignableEmployeeIds(): array
    {
        /** @var User $user */
        $user = $this->user();

        return User::query()->manageableBy($user)->active()->pluck('id')->all();
    }
}
