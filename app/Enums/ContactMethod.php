<?php

namespace App\Enums;

enum ContactMethod: string
{
    case Email = 'email';
    case Phone = 'phone';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Phone => 'Phone',
        };
    }

    /**
     * Name of the matching icon in the `x-icon` component.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Email => 'mail',
            self::Phone => 'phone',
        };
    }
}
