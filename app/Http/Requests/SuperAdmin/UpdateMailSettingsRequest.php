<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The SMTP server used for application email. The password is write-only:
 * leaving it empty keeps the stored password, and it is never shown.
 */
class UpdateMailSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-system-settings') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'host' => ['nullable', 'required_if_accepted:enabled', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::in(['tls', 'ssl', 'none'])],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'forget_password' => ['boolean'],
            'from_address' => ['nullable', 'required_if_accepted:enabled', 'string', 'email:rfc', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'host.regex' => __('Enter a host name such as smtp.gmail.com.'),
            'host.required_if_accepted' => __('Enter the SMTP host to use this server.'),
            'from_address.required_if_accepted' => __('Enter the sender address to use this server.'),
        ];
    }
}
