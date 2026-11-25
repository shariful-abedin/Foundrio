<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * A work update: a progress note, files, or both. Files are checked by their
 * content (`mimes`) as well as their name (`extensions`), limited in size
 * and number, and stored privately by App\Services\TaskFileStorage.
 */
class StoreTaskUpdateRequest extends FormRequest
{
    /**
     * File types accepted on tasks: documents, spreadsheets, presentations,
     * plain text and images, and zip archives of drawings.
     */
    public const ALLOWED_EXTENSIONS = 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,png,jpg,jpeg,webp,zip';

    public const MAX_FILE_KILOBYTES = 10240;

    public const MAX_FILES = 5;

    /**
     * Determine if the user is authorized to make this request. The policy's
     * response is returned as is, so a record the user may not see stays a
     * 404 rather than a 403.
     */
    public function authorize(): Response
    {
        return Gate::inspect('postUpdate', $this->route('task'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'required_without:files', 'string', 'max:5000'],
            'files' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'files.*' => [
                'file',
                'max:'.self::MAX_FILE_KILOBYTES,
                'mimes:'.self::ALLOWED_EXTENSIONS,
                'extensions:'.self::ALLOWED_EXTENSIONS,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'notes.required_without' => __('Describe your progress or attach at least one file.'),
            'files.max' => __('Attach at most :max files at a time.', ['max' => self::MAX_FILES]),
            'files.*.max' => __('Each file must be 10 MB or smaller.'),
            'files.*.mimes' => __('Upload PDF, Office, text, image or zip files only.'),
            'files.*.extensions' => __('Upload PDF, Office, text, image or zip files only.'),
        ];
    }

    /**
     * @return list<UploadedFile>
     */
    public function uploads(): array
    {
        return array_values($this->file('files', []));
    }
}
