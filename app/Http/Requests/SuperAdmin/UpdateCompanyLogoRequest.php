<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

/**
 * The logo must be a real PNG, JPEG or WebP image (checked by its content,
 * not only its name) of at most 1 MB and 4000 pixels per side. SVG is
 * refused because it can carry scripts.
 */
class UpdateCompanyLogoRequest extends FormRequest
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
            'logo' => ['required', File::image()->types(['png', 'jpg', 'jpeg', 'webp'])->max(10240), 'dimensions:min_width=32,min_height=32,max_width=4000,max_height=4000'],
        ];
    }
}
