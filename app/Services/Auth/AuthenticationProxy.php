<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\SystemSettings;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * Proxy pattern, Proxy: a protection proxy in front of
 * RealAuthenticationService that stops password guessing.
 *
 * Each email address gets MAX_FAILED_ATTEMPTS attempts in a window of
 * DECAY_SECONDS that starts with its first failed attempt. Once they are used
 * up, further attempts are refused before any password is checked, until the
 * window ends. A Super Admin can change both limits (login rules, stored by
 * App\Services\SystemSettings); the constants are the defaults. A successful login clears the count, and so does
 * clearFailedAttempts() once the owner has proved control of the address.
 *
 * The count is kept server-side by Laravel's rate limiter (in the cache),
 * under a hash of the submitted email address. It is kept whether or not an
 * account uses that address, so a lockout looks the same for every address,
 * and nothing the browser sends can raise, lower or reset it.
 */
class AuthenticationProxy implements AuthenticationService
{
    public const MAX_FAILED_ATTEMPTS = 5;

    public const DECAY_SECONDS = 15 * 60;

    public function __construct(
        private RealAuthenticationService $realService,
        private RateLimiter $limiter,
        private ?SystemSettings $settings = null,
    ) {}

    public function authenticate(Request $request): ?User
    {
        $key = $this->throttleKey($request);

        // The attempt is counted before the password is checked, so a burst of
        // parallel requests cannot all get in under the limit.
        if ($this->limiter->hit($key, $this->decaySeconds()) > $this->maxFailedAttempts()) {
            $this->refuse($request, $key);
        }

        $user = $this->realService->authenticate($request);

        if ($user !== null) {
            $this->limiter->clear($key);
        }

        return $user;
    }

    /**
     * End the lockout of one email address at once by forgetting the failed
     * attempts counted against it. Every other address keeps its count.
     *
     * Only called once the owner has entered the code emailed to the address
     * or has just reset its password (see PasswordResetController). Anyone
     * who can do that could reset the password anyway, so this gives an
     * attacker nothing.
     */
    public function clearFailedAttempts(string $email): void
    {
        $this->limiter->clear($this->throttleKeyFor($email));
    }

    /**
     * Failed attempts allowed per window: the login rule a Super Admin set,
     * or MAX_FAILED_ATTEMPTS.
     */
    public function maxFailedAttempts(): int
    {
        return $this->settings?->maxFailedAttempts() ?? self::MAX_FAILED_ATTEMPTS;
    }

    /**
     * Length of the lockout window in seconds: the login rule a Super Admin
     * set, or DECAY_SECONDS.
     */
    public function decaySeconds(): int
    {
        return $this->settings?->lockoutSeconds() ?? self::DECAY_SECONDS;
    }

    private function throttleKey(Request $request): string
    {
        return $this->throttleKeyFor($request->string(Fortify::username())->toString());
    }

    /**
     * One count per email address rather than per IP address, so switching
     * networks gains an attacker no extra guesses, and one person's successful
     * login never clears another person's count.
     */
    private function throttleKeyFor(string $email): string
    {
        return 'login-attempts:'.hash('sha256', Str::transliterate(Str::lower($email)));
    }

    /**
     * Audits the lockout and answers with a generic message on the email
     * field: 429 for JSON clients, otherwise a redirect back to the sign-in
     * form the attempt came from.
     *
     * @throws ValidationException
     */
    private function refuse(Request $request, string $key): never
    {
        event(new Lockout($request));

        $minutes = max(1, (int) ceil($this->limiter->availableIn($key) / 60));

        throw ValidationException::withMessages([
            Fortify::username() => [trans_choice(
                'Too many failed login attempts. Please try again in :minutes minute.|Too many failed login attempts. Please try again in :minutes minutes.',
                $minutes,
                ['minutes' => $minutes],
            )],
        ])->status(Response::HTTP_TOO_MANY_REQUESTS)
            // Every account is staff, and staff sign in at /admin/login.
            ->redirectTo(route('admin.login'));
    }
}
