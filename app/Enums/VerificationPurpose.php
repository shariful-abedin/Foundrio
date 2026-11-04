<?php

namespace App\Enums;

/**
 * What an emailed verification code unlocks. A code issued for one purpose
 * is never accepted for another.
 */
enum VerificationPurpose: string
{
    case PasswordReset = 'password_reset';
}
