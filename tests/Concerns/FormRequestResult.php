<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Http\FormRequest;

/**
 * What happened when a form request was submitted in a test: whether the
 * user was allowed (authorize()), and which validation errors were found.
 */
class FormRequestResult
{
    /**
     * @param  array<string, list<string>>  $errors  validation messages per field
     * @param  int|null  $status  403 or 404 when refused, 422 when validation failed, null when it passed
     */
    public function __construct(
        public readonly FormRequest $request,
        public readonly bool $authorized,
        public readonly ?int $status = null,
        public readonly array $errors = [],
        public readonly ?string $redirectTo = null,
    ) {}

    /**
     * Allowed and valid: the controller action would run.
     */
    public function passed(): bool
    {
        return $this->authorized && $this->errors === [];
    }

    /**
     * The first validation message for a field, or null when the field is valid.
     */
    public function error(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }
}
