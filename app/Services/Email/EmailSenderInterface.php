<?php

namespace App\Services\Email;

/**
 * Adapter pattern, Target: the one way the application sends email.
 *
 * Services such as VerificationService depend on this interface only, never
 * on Laravel's mail classes or a particular provider. The container resolves
 * it to EmailAdapter (see AppServiceProvider).
 */
interface EmailSenderInterface
{
    public function send(EmailMessage $message): void;
}
