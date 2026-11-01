<?php

namespace App\Http\Requests\Workspace;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Moves a task to another status. The allowed targets depend on the role:
 * see TaskStatus::allowedTransitionsFor().
 */
class UpdateTaskStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request. The policy's
     * response is returned as is, so a record the user may not see stays a
     * 404 rather than a 403.
     */
    public function authorize(): Response
    {
        return Gate::inspect('changeStatus', $this->route('task'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TaskStatus::class)],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('status')) {
                    return;
                }

                /** @var Task $task */
                $task = $this->route('task');
                /** @var User $user */
                $user = $this->user();
                $target = TaskStatus::from($this->string('status')->toString());

                if (! $task->status->canTransitionTo($target, $user->role)) {
                    $validator->errors()->add('status', $target === $task->status
                        ? __('The task is already :status.', ['status' => $target->label()])
                        : __('You cannot move this task to :status.', ['status' => $target->label()]));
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
            'status.required' => __('Choose a status.'),
            'status.enum' => __('Choose one of the listed statuses.'),
        ];
    }
}
