<?php

namespace App\Enums;

/**
 * Input type of an editable website content block. Every type is stored and
 * rendered as escaped plain text; none of them allows HTML.
 */
enum ContentType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Email = 'email';
    case Phone = 'phone';
    case Url = 'url';

    /**
     * Validation rules applied to a value of this type.
     *
     * @return list<string>
     */
    public function rules(): array
    {
        return match ($this) {
            self::Text => ['nullable', 'string', 'max:255'],
            self::Textarea => ['nullable', 'string', 'max:5000'],
            self::Email => ['nullable', 'string', 'email:rfc', 'max:190'],
            self::Phone => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s]+$/'],
            self::Url => ['nullable', 'string', 'url:https', 'max:255'],
        };
    }
}
