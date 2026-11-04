<?php

namespace App\Services\Auth;

use App\Enums\VerificationPurpose;
use App\Models\VerificationCode;
use App\Services\Email\EmailMessage;
use App\Services\Email\EmailSenderInterface;
use Illuminate\Cache\RateLimiter;
use Illuminate\Validation\ValidationException;

use function Illuminate\Support\defer;

/**
 * Issues and checks the 6-digit codes emailed for password resets. Emails
 * leave through EmailSenderInterface (the Adapter pattern's Target), so this
 * class (the Adapter pattern's client) never touches Laravel's mail system
 * directly.
 *
 * - Codes come from a cryptographically secure generator; only a keyed hash
 *   (HMAC-SHA256 with the application key) is stored.
 * - A code expires after CODE_LIFETIME_MINUTES, allows MAX_ATTEMPTS guesses,
 *   works once and is replaced whenever a new one is sent.
 * - An address may be sent one code every RESEND_COOLDOWN_SECONDS and at
 *   most MAX_CODES_PER_HOUR codes an hour.
 */
class VerificationService
{
    public const CODE_LIFETIME_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_CODES_PER_HOUR = 5;

    public function __construct(
        private EmailSenderInterface $emailSender,
        private RateLimiter $limiter,
    ) {}

    /**
     * Create a new code for the address, replacing any earlier one, and email it.
     *
     * With $deliver false the code is stored but not emailed. The password
     * reset flow does this for an address without an eligible account, so
     * every later step behaves exactly as it would for a real one.
     *
     * @param  string  $errorKey  the form field that shows a "please wait" message
     *
     * @throws ValidationException when the address has to wait before another code is sent
     */
    public function send(VerificationPurpose $purpose, string $email, string $errorKey, bool $deliver = true): void
    {
        $this->reserveSending($purpose, $email, $errorKey);

        $code = $this->generateCode();

        VerificationCode::query()->where('purpose', $purpose)->where('email', $email)->delete();

        VerificationCode::create([
            'purpose' => $purpose,
            'email' => $email,
            'code_hash' => $this->hash($code),
            'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES),
        ]);

        if ($deliver) {
            // Sent after the response has gone out, so neither the time the mail
            // server takes nor a delivery failure can reveal whether an account
            // exists. A failed delivery is still reported to the error log.
            defer(fn () => $this->emailSender->send($this->message($purpose, $email, $code)));
        }
    }

    /**
     * Accept the code once, if it is the current code for this address and purpose.
     *
     * @throws ValidationException when the code is wrong, expired, out of attempts or already used
     */
    public function verify(VerificationPurpose $purpose, string $email, string $code): void
    {
        $record = VerificationCode::query()
            ->where('purpose', $purpose)
            ->where('email', $email)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if ($record === null) {
            $this->reject(__('This code is no longer valid. Please request a new code.'));
        }

        if ($record->isExpired()) {
            $this->reject(__('This code has expired. Please request a new code.'));
        }

        // The attempt is counted atomically before the comparison, so parallel
        // guesses cannot get past the limit.
        $reserved = VerificationCode::query()
            ->whereKey($record->getKey())
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->increment('attempts');

        if ($reserved === 0) {
            $this->reject(__('Too many incorrect attempts. Please request a new code.'));
        }

        if (! hash_equals($record->code_hash, $this->hash($code))) {
            $attemptsLeft = self::MAX_ATTEMPTS - $record->attempts - 1;

            $this->reject($attemptsLeft > 0
                ? trans_choice('The code is incorrect. You have :count attempt left.|The code is incorrect. You have :count attempts left.', $attemptsLeft)
                : __('Too many incorrect attempts. Please request a new code.'));
        }

        // Only the first request to mark the code as used succeeds.
        $claimed = VerificationCode::query()
            ->whereKey($record->getKey())
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        if ($claimed === 0) {
            $this->reject(__('This code is no longer valid. Please request a new code.'));
        }
    }

    /**
     * Counts the code against the cooldown and the hourly limit before it is
     * created, so parallel requests cannot slip past either of them.
     *
     * @throws ValidationException
     */
    private function reserveSending(VerificationPurpose $purpose, string $email, string $errorKey): void
    {
        $key = $purpose->value.':'.hash('sha256', $email);

        if ($this->limiter->hit('verification-cooldown:'.$key, self::RESEND_COOLDOWN_SECONDS) > 1) {
            $seconds = max(1, $this->limiter->availableIn('verification-cooldown:'.$key));

            throw ValidationException::withMessages([
                $errorKey => trans_choice('Please wait :count second before requesting another code.|Please wait :count seconds before requesting another code.', $seconds),
            ]);
        }

        if ($this->limiter->hit('verification-hourly:'.$key, 60 * 60) > self::MAX_CODES_PER_HOUR) {
            $minutes = max(1, (int) ceil($this->limiter->availableIn('verification-hourly:'.$key) / 60));

            throw ValidationException::withMessages([
                $errorKey => trans_choice('Too many codes have been requested. Please try again in :count minute.|Too many codes have been requested. Please try again in :count minutes.', $minutes),
            ]);
        }
    }

    /**
     * Six digits from the operating system's cryptographically secure generator.
     */
    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Without the application key, the stored hash cannot be matched against
     * the million possible codes.
     */
    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private function message(VerificationPurpose $purpose, string $email, string $code): EmailMessage
    {
        $site = config('site.name');

        return match ($purpose) {
            VerificationPurpose::PasswordReset => new EmailMessage(
                to: $email,
                subject: __('Your :site password reset code', ['site' => $site]),
                heading: __('Reset your password'),
                introLines: [__('Enter this code on the :site website to choose a new password:', ['site' => $site])],
                code: $code,
                outroLines: [
                    __('The code expires in :minutes minutes and can only be used once.', ['minutes' => self::CODE_LIFETIME_MINUTES]),
                    __('Never share this code. The :site team will never ask you for it.', ['site' => $site]),
                    __('If you did not ask to reset your password, you can ignore this email. Your password will not change.'),
                ],
            ),
        };
    }

    /**
     * @throws ValidationException
     */
    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['code' => $message]);
    }
}
