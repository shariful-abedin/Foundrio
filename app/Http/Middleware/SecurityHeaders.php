<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds browser security headers to every web response, including a nonce
 * based Content-Security-Policy that Vite tags automatically participate in.
 */
class SecurityHeaders
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;

        // Laravel's debug exception page relies on inline assets; only skip the
        // policy there, and only while debug mode is on.
        $isDebugErrorPage = config('app.debug') && $response->getStatusCode() >= 500;

        if (! $isDebugErrorPage) {
            $headers->set('Content-Security-Policy', $this->contentSecurityPolicy($request));
        }

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), browsing-topics=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->remove('X-Powered-By');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Pages rendered for a signed-in user may contain confidential data;
        // keep them out of shared caches and the back/forward cache.
        if ($request->user() !== null && ! $headers->has('Content-Disposition')) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function contentSecurityPolicy(Request $request): string
    {
        $nonce = Vite::cspNonce();
        $fonts = 'https://fonts.bunny.net';

        $scriptSrc = ["'self'", "'nonce-{$nonce}'"];
        $styleSrc = ["'self'", "'nonce-{$nonce}'", $fonts];
        $connectSrc = ["'self'"];

        if (Vite::isRunningHot()) {
            $devServer = rtrim((string) file_get_contents(Vite::hotFile()));
            $devSocket = preg_replace('/^http/', 'ws', $devServer);

            $scriptSrc[] = $devServer;
            // The Vite client injects <style> tags during development only.
            $styleSrc = ["'self'", "'unsafe-inline'", $fonts, $devServer];
            $connectSrc[] = $devServer;
            $connectSrc[] = $devSocket;
        }

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => $scriptSrc,
            'style-src' => $styleSrc,
            'font-src' => ["'self'", $fonts, 'data:'],
            'img-src' => ["'self'", 'data:', 'blob:'],
            'connect-src' => $connectSrc,
            'media-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
        ];

        $policy = collect($directives)
            ->map(fn (array $sources, string $directive): string => $directive.' '.implode(' ', array_unique($sources)))
            ->implode('; ');

        return $request->isSecure() ? $policy.'; upgrade-insecure-requests' : $policy;
    }
}
