<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

/**
 * Fortify's login request with stricter input rules. Only the credentials
 * are read; anything else in the payload, such as a role, is ignored because
 * the role always comes from the user record.
 */
class LoginRequest extends FortifyLoginRequest
{
    /**
     * Staff sessions end with the browser session, so "remember me" is never
     * honoured, even if a request asks for it.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['remember' => false]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            Fortify::username() => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            Fortify::username().'.required' => __('Enter your email address.'),
            Fortify::username().'.email' => __('Enter a valid email address.'),
            'password.required' => __('Enter your password.'),
        ];
    }
}
