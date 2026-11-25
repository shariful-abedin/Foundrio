<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\Backups\DatabaseBackupManager;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An uploaded backup file. Its contents are verified (decrypted and checked)
 * by DatabaseBackupManager::import() before it is kept.
 */
class UploadBackupRequest extends FormRequest
{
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
            'backup' => ['required', 'file', 'extensions:fbk', 'max:'.DatabaseBackupManager::MAX_UPLOAD_KILOBYTES],
        ];
    }
}
