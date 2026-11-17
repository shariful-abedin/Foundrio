<?php

namespace App\Providers;

use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use App\Models\User;
use App\Services\Auth\AuthenticationProxy;
use App\Services\Auth\AuthenticationService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;
use Symfony\Component\HttpFoundation\Response;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FortifyLoginRequest::class, LoginRequest::class);

        // Proxy pattern: whoever asks for the authentication service gets the
        // proxy, which guards the real one.
        $this->app->bind(AuthenticationService::class, AuthenticationProxy::class);

        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        // Every sign-in goes through AuthenticationProxy, which limits failed
        // attempts before RealAuthenticationService checks the password.
        Fortify::authenticateUsing(
            fn (Request $request): ?User => $this->app->make(AuthenticationService::class)->authenticate($request),
        );

        // Only staff have accounts, and they sign in at /admin/login, so
        // Fortify's /login page (and every "sign in" link to it) forwards there.
        Fortify::loginView(fn () => redirect()->route('admin.login'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        RateLimiter::for('login', function (Request $request) {
            // Failed attempts per email address are limited by AuthenticationProxy;
            // this only stops one client from working through many addresses.
            return Limit::perMinute(30)->by('login-ip|'.$request->ip())->response($this->lockedOutResponse(...));
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }

    /**
     * Shown when the per-IP login limiter trips: the throttle message appears
     * on the sign-in form instead of a bare 429 page, and the lockout is audited.
     *
     * @param  array<string, int|string>  $headers
     */
    private function lockedOutResponse(Request $request, array $headers): Response
    {
        event(new Lockout($request));

        $seconds = (int) ($headers['Retry-After'] ?? 60);
        $message = __('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]);

        if ($request->expectsJson()) {
            return new JsonResponse([
                'message' => $message,
                'errors' => [Fortify::username() => [$message]],
            ], Response::HTTP_TOO_MANY_REQUESTS, $headers);
        }

        return redirect()->route('admin.login')
            ->withInput($request->only(Fortify::username(), 'remember'))
            ->withErrors([Fortify::username() => $message]);
    }
}
