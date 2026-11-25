<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Blocking an account: a reason is required, and the block either ends at a
 * chosen time within a year or lasts until it is lifted.
 */
class BlockAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request. The policy's
     * message (e.g. "The original Super Admin account is protected.") is
     * shown as is.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageAccountSecurity', $this->route('account'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'blocked_until' => ['nullable', 'date', 'after:now', 'before_or_equal:'.now()->addYear()->toDateString()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'blocked_until.after' => __('The end of the block must be in the future.'),
            'blocked_until.before_or_equal' => __('A timed block can last at most one year; leave the date empty to block until further notice.'),
        ];
    }

    public function until(): ?Carbon
    {
        $until = $this->validated('blocked_until');

        return $until === null ? null : Carbon::parse($until);
    }
}
