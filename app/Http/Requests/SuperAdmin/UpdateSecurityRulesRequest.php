<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Login rules: how many failed sign-ins an address gets and how long it is
 * then locked. The bounds keep the protection from being switched off.
 */
class UpdateSecurityRulesRequest extends FormRequest
{
    public const MIN_ATTEMPTS = 3;

    public const MAX_ATTEMPTS = 10;

    public const MIN_LOCKOUT_MINUTES = 5;

    public const MAX_LOCKOUT_MINUTES = 120;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-security') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'max_failed_attempts' => ['required', 'integer', 'between:'.self::MIN_ATTEMPTS.','.self::MAX_ATTEMPTS],
            'lockout_minutes' => ['required', 'integer', 'between:'.self::MIN_LOCKOUT_MINUTES.','.self::MAX_LOCKOUT_MINUTES],
        ];
    }
}
