<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Restoring replaces every record in the database, so it must be confirmed
 * twice: by typing the confirmation phrase and ticking the acknowledgement.
 * (The route also requires a fresh password confirmation.)
 */
class RestoreBackupRequest extends FormRequest
{
    public const CONFIRMATION_PHRASE = 'RESTORE';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-backups') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'string', 'in:'.self::CONFIRMATION_PHRASE],
            'acknowledge' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirmation.required' => __('Type :phrase in capitals to confirm.', ['phrase' => self::CONFIRMATION_PHRASE]),
            'confirmation.in' => __('Type :phrase in capitals to confirm.', ['phrase' => self::CONFIRMATION_PHRASE]),
            'acknowledge.accepted' => __('Tick the box to confirm that the current data will be replaced.'),
        ];
    }
}
