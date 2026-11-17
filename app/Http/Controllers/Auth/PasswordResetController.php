<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\ResetUserPassword;
use App\Enums\VerificationPurpose;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AuthenticationProxy;
use App\Services\Auth\VerificationService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Forgot password with email verification: the email address is entered, a
 * 6-digit code is emailed (through the Adapter pattern, see
 * VerificationService), and only once that code is entered may a new
 * password be chosen.
 *
 * Every step answers the same way whether or not the address belongs to an
 * account that may be reset, so the flow cannot be used to discover
 * accounts. Deactivated accounts never receive a code and are never reset.
 *
 * Entering the right code, and later saving the new password, ends any
 * sign-in lockout on that account's address (AuthenticationProxy), so its
 * owner can sign in at once instead of waiting out the lockout.
 */
class PasswordResetController extends Controller
{
    private const EMAIL_SESSION_KEY = 'password_reset.email';

    private const VERIFIED_SESSION_KEY = 'password_reset.verified';

    /**
     * How long a verified visitor has to choose the new password.
     */
    private const VERIFIED_FOR_MINUTES = 10;

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request, VerificationService $verification): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:255']], [
            'email.required' => __('Enter your email address.'),
            'email.email' => __('Enter a valid email address.'),
        ]);
        $email = Str::lower($validated['email']);

        $verification->send(VerificationPurpose::PasswordReset, $email, 'email', deliver: $this->resettableUser($email) !== null);

        $request->session()->forget(self::VERIFIED_SESSION_KEY);
        $request->session()->put(self::EMAIL_SESSION_KEY, $email);

        return redirect()->route('password.verify')->with('status', $this->codeSentMessage());
    }

    public function showVerificationForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if ($email === null) {
            return redirect()->route('password.request');
        }

        return view('auth.verify-code', ['email' => $email]);
    }

    public function verify(Request $request, VerificationService $verification, AuthenticationProxy $loginAttempts): RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if ($email === null) {
            return redirect()->route('password.request');
        }

        $request->validate(['code' => ['required', 'string', 'digits:6']], [
            'code.required' => __('Enter the 6-digit code from the email.'),
            'code.digits' => __('Enter the 6-digit code from the email.'),
        ]);

        $verification->verify(VerificationPurpose::PasswordReset, $email, $request->string('code')->toString());

        $user = $this->resettableUser($email);

        if ($user === null) {
            // Only reachable by guessing a code that was never sent.
            throw ValidationException::withMessages(['code' => __('This code is no longer valid. Please request a new code.')]);
        }

        $loginAttempts->clearFailedAttempts($user->email);

        $request->session()->forget(self::EMAIL_SESSION_KEY);
        $request->session()->put(self::VERIFIED_SESSION_KEY, [
            'user_id' => $user->getKey(),
            'expires_at' => now()->addMinutes(self::VERIFIED_FOR_MINUTES)->getTimestamp(),
        ]);
        $request->session()->regenerate();

        return redirect()->route('password.reset');
    }

    public function resend(Request $request, VerificationService $verification): RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if ($email === null) {
            return redirect()->route('password.request');
        }

        $verification->send(VerificationPurpose::PasswordReset, $email, 'resend', deliver: $this->resettableUser($email) !== null);

        return back()->with('status', $this->codeSentMessage());
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $user = $this->verifiedUser($request);

        if ($user === null) {
            return $this->redirectToStart();
        }

        return view('auth.reset-password', ['email' => $user->email]);
    }

    public function update(Request $request, ResetUserPassword $resetter, AuthenticationProxy $loginAttempts): RedirectResponse
    {
        $user = $this->verifiedUser($request);

        if ($user === null) {
            return $this->redirectToStart();
        }

        $resetter->reset($user, $request->only('password', 'password_confirmation'));

        // Cleared again: failed attempts may have locked the address while
        // the new password was being chosen.
        $loginAttempts->clearFailedAttempts($user->email);

        $request->session()->forget(self::VERIFIED_SESSION_KEY);

        event(new PasswordReset($user));

        return redirect()->route('admin.login')
            ->with('status', __('Your password has been reset. You can now sign in with your new password.'));
    }

    private function codeSentMessage(): string
    {
        return __('If an account exists for this email, a verification code has been sent.');
    }

    /**
     * Only active staff accounts can reset a password; any other address is
     * treated like an unknown one, with the same generic message.
     */
    private function resettableUser(string $email): ?User
    {
        $user = User::query()->where('email', $email)->first();

        return $user?->is_active && $user->isStaff() ? $user : null;
    }

    /**
     * The account whose code was accepted in this session, checked again in
     * case it was deactivated (or is not a staff account) since.
     */
    private function verifiedUser(Request $request): ?User
    {
        $verified = $request->session()->get(self::VERIFIED_SESSION_KEY);

        if (! is_array($verified) || $verified['expires_at'] < now()->getTimestamp()) {
            return null;
        }

        $user = User::query()->find($verified['user_id']);

        return $user?->is_active && $user->isStaff() ? $user : null;
    }

    private function redirectToStart(): RedirectResponse
    {
        return redirect()->route('password.request')->withErrors([
            'email' => __('Please verify your email address with a new code before choosing a password.'),
        ]);
    }
}
