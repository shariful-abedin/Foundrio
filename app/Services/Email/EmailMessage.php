<?php

namespace App\Services\Email;

/**
 * An email described in the application's own terms: who it is for, what it
 * says and, optionally, a one-time code to show prominently. It knows
 * nothing about Laravel's mail system; EmailAdapter does the translation.
 */
readonly class EmailMessage
{
    /**
     * @param  list<string>  $introLines  paragraphs shown before the code
     * @param  list<string>  $outroLines  paragraphs shown after the code
     */
    public function __construct(
        public string $to,
        public string $subject,
        public string $heading,
        public array $introLines,
        public ?string $code = null,
        public array $outroLines = [],
    ) {}
}
