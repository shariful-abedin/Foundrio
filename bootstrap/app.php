<?php

use App\Enums\UserRole;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottleSensitiveAuthRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global, so 404s for unknown URLs carry the headers too.
        $middleware->prepend(SecurityHeaders::class);

        // Ends every other session of a user once their password changes or
        // is reset, so a stolen session does not outlive the new password.
        $middleware->authenticateSessions();

        $middleware->web(append: [
            EnsureAccountIsActive::class,
            ThrottleSensitiveAuthRequests::class,
        ]);

        // The JSON API (routes/api.php) always answers in JSON and is rate
        // limited per user (the "api" limiter in AppServiceProvider).
        $middleware->api(prepend: [ForceJsonResponse::class]);
        $middleware->throttleApi();

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'password.changed' => EnsurePasswordIsChanged::class,
        ]);

        // Guests reaching any staff page (admin, employee or shared workspace)
        // are sent to the staff sign-in page.
        $middleware->redirectGuestsTo(
            fn (Request $request): string => $request->is(...UserRole::staffPathPatterns()) ? route('admin.login') : route('login'),
        );
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->role->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'code', 'recovery_code']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // To API clients a missing record, an unknown URL and a record they
        // may not see all look the same, and the response never names a
        // model or carries a stack trace.
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request): ?JsonResponse {
            if ($request->is('api/*') && $exception->getStatusCode() === Response::HTTP_NOT_FOUND) {
                return new JsonResponse(['message' => 'Not found.'], Response::HTTP_NOT_FOUND);
            }

            return null;
        });
    })->create();
