<?php

namespace App\Enums\Concerns;

/**
 * For backed enums with a `label()` method: lists the cases as choices for a
 * `<select>`, e.g. the `x-form.select` component's `options`.
 */
trait HasOptions
{
    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
