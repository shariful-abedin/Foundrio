<?php

/*
 * Tests for App\Http\Middleware\SecurityHeaders::contentSecurityPolicy: the exact
 * Content-Security-Policy sent with each page, its per-request nonce and the extra
 * sources allowed while the Vite development server runs (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Http/Middleware/SecurityHeadersPolicyTest.php
 */

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    // Point Vite at a hot file that does not exist, so a running `npm run dev` cannot affect the results.
    Vite::useHotFile(sys_get_temp_dir().'/foundrio-no-hot-file-'.uniqid());
});

describe('SecurityHeaders::contentSecurityPolicy (private, via handle)', function () {
    // Expected: on a plain HTTP request without the Vite dev server the policy is exactly
    // "default-src 'self'; script-src 'self' 'nonce-…'; style-src 'self' 'nonce-…'
    // https://fonts.bunny.net; font-src 'self' https://fonts.bunny.net data:; img-src
    // 'self' data: blob:; connect-src 'self'; media-src 'self'; object-src 'none';
    // base-uri 'self'; form-action 'self'; frame-ancestors 'none'".
    it('allows only the site itself, nonce-tagged scripts and styles, and the font host', function () {
        $policy = (new SecurityHeaders)->handle(Request::create('http://foundrio.test/'), fn (): Response => new Response('ok'))
            ->headers->get('Content-Security-Policy');
        $nonce = Vite::cspNonce();

        expect($policy)->toBe(implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'nonce-{$nonce}' https://fonts.bunny.net",
            "font-src 'self' https://fonts.bunny.net data:",
            "img-src 'self' data: blob:",
            "connect-src 'self'",
            "media-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));
    });

    // Expected: every request gets a new 40-character nonce, used in both script-src and
    // style-src, so two requests never share one.
    it('uses a fresh nonce for every request', function () {
        $nonces = collect(range(1, 2))->map(function (): string {
            $policy = (new SecurityHeaders)->handle(Request::create('/'), fn (): Response => new Response('ok'))
                ->headers->get('Content-Security-Policy');
            preg_match_all("/'nonce-([^']+)'/", $policy, $matches);

            expect($matches[1])->toHaveCount(2)
                ->and($matches[1][0])->toBe($matches[1][1])->toHaveLength(40);

            return $matches[1][0];
        });

        expect($nonces[0])->not->toBe($nonces[1]);
    });

    // Expected: while the Vite dev server (http://[::1]:5173) runs, scripts may also load
    // from it, styles allow 'unsafe-inline' (and drop the nonce), and connect-src adds
    // the server and its websocket ws://[::1]:5173.
    it('adds the Vite development server while it is running', function () {
        $hotFile = (string) tempnam(sys_get_temp_dir(), 'foundrio-hot');
        file_put_contents($hotFile, "http://[::1]:5173\n");

        try {
            Vite::useHotFile($hotFile);
            $policy = (new SecurityHeaders)->handle(Request::create('/'), fn (): Response => new Response('ok'))
                ->headers->get('Content-Security-Policy');
        } finally {
            unlink($hotFile);
        }

        $nonce = Vite::cspNonce();
        expect($policy)->toContain("script-src 'self' 'nonce-{$nonce}' http://[::1]:5173;")
            ->toContain("style-src 'self' 'unsafe-inline' https://fonts.bunny.net http://[::1]:5173;")
            ->toContain("connect-src 'self' http://[::1]:5173 ws://[::1]:5173;");
    });
});
