{{--
    Shared layout for every error page (resources/views/errors/*.blade.php).

    It is deliberately self-contained: it needs no database, no session and
    no Vite build, uses its own stylesheet and script (public/css/errors.css,
    public/js/errors.js) and never prints the exception's message, so no
    internal detail reaches the visitor. It is also pre-rendered by
    `php artisan down --render="errors::503"`, where only $retryAfter is set.

    Data from each page: $code (int), $retryable (bool, shows "Try again"),
    $backMode ('reload' loads the previous page afresh). Sections: label,
    heading, message, optional note, illustration.
--}}
@php
    $statusCode = (int) ($code ?? 500);
    $tone = $statusCode >= 500 ? 'server' : 'client';
    $pageLabel = trim($__env->yieldContent('label')) ?: 'Error';
    $siteName = config('site.name') ?: 'Foundrio';
    $homeUrl = url('/');

    $retryAfterSeconds = $retryAfter ?? null;

    if ($retryAfterSeconds === null && isset($exception) && method_exists($exception, 'getHeaders')) {
        $retryAfterSeconds = $exception->getHeaders()['Retry-After'] ?? null;
    }

    $retryAfterText = null;

    if (is_numeric($retryAfterSeconds) && (int) $retryAfterSeconds > 0) {
        $retryAfterText = (int) $retryAfterSeconds < 60
            ? (int) $retryAfterSeconds.' sec'
            : (int) ceil($retryAfterSeconds / 60).' min';
    }

    $assetVersion = static function (string $path): string {
        $file = public_path($path);

        return is_file($file) ? (string) filemtime($file) : '1';
    };

    try {
        $errorPageFonts = \Illuminate\Support\Facades\Vite::fonts();
    } catch (\Throwable) {
        $errorPageFonts = '';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="#0c0d0e">

        <title>{{ $statusCode }} · {{ $pageLabel }} — {{ $siteName }}</title>

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        {{ $errorPageFonts }}
        <link rel="stylesheet" href="{{ asset('css/errors.css') }}?v={{ $assetVersion('css/errors.css') }}">
        <script src="{{ asset('js/errors.js') }}?v={{ $assetVersion('js/errors.js') }}" defer></script>
    </head>
    <body class="error-page error-page--{{ $tone }} error-page--{{ $statusCode }}">
        <div class="error-page-backdrop" aria-hidden="true">
            <div class="error-page-grid"></div>
            <div class="error-page-glow"></div>
            <span class="error-page-numeral">{{ $statusCode }}</span>
        </div>

        <div class="error-page-shell">
            <header class="error-page-header">
                <a href="{{ $homeUrl }}" class="error-page-brand" aria-label="{{ $siteName }} — homepage">
                    <svg class="error-page-brand-mark" viewBox="0 0 32 32" fill="none" aria-hidden="true" focusable="false">
                        <rect x="1" y="1" width="30" height="30" stroke="currentColor" stroke-width="1.5" />
                        <path d="M11 25V8h12M11 16.5h8.5" stroke="currentColor" stroke-width="2.5" stroke-linecap="square" />
                        <rect x="21.5" y="21.5" width="3" height="3" class="error-page-brand-mark-accent" />
                    </svg>
                    <span class="error-page-brand-text">
                        <span class="error-page-brand-name">{{ $siteName }}</span>
                        <span class="error-page-brand-descriptor">{{ config('site.descriptor') }}</span>
                    </span>
                </a>

                <p class="error-page-status">
                    <span class="error-page-status-dot" aria-hidden="true"></span>
                    Status {{ $statusCode }}
                </p>
            </header>

            <main class="error-page-main" id="main">
                <section class="error-page-content" aria-labelledby="error-page-title">
                    <p class="error-page-eyebrow">
                        Error {{ $statusCode }}
                        <span class="error-page-eyebrow-divider" aria-hidden="true">/</span>
                        {{ $pageLabel }}
                    </p>

                    <h1 id="error-page-title" class="error-page-title">@yield('heading')</h1>

                    <p class="error-page-message">@yield('message')</p>

                    @hasSection('note')
                        <p class="error-page-note">@yield('note')</p>
                    @endif

                    <div class="error-page-actions">
                        <a href="{{ $homeUrl }}" class="error-page-button error-page-button--primary">
                            <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M3 9.5 10 3l7 6.5M5 8v9h10V8M8.5 17v-4.5h3V17" /></svg>
                            Back to Homepage
                        </a>

                        <a
                            href="{{ $homeUrl }}"
                            class="error-page-button error-page-button--ghost"
                            data-error-page-back
                            @if (($backMode ?? null) === 'reload') data-error-page-back-mode="reload" @endif
                        >
                            <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M16 10H4M9 5l-5 5 5 5" /></svg>
                            Go Back
                        </a>

                        @if ($retryable ?? false)
                            <button type="button" class="error-page-button error-page-button--ghost" data-error-page-reload hidden>
                                <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M16.2 10a6.2 6.2 0 1 1-1.8-4.4M16.2 3.6v3.9h-3.9" /></svg>
                                Try Again
                            </button>
                        @endif
                    </div>

                    <dl class="error-page-meta">
                        <div>
                            <dt>Status code</dt>
                            <dd>{{ $statusCode }}</dd>
                        </div>
                        <div>
                            <dt>Reference</dt>
                            <dd>{{ $pageLabel }}</dd>
                        </div>
                        @if ($retryAfterText)
                            <div>
                                <dt>Retry after</dt>
                                <dd>{{ $retryAfterText }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <div class="error-page-figure" aria-hidden="true">
                    <div class="error-page-sheet">
                        <span class="error-page-corner error-page-corner--tl"></span>
                        <span class="error-page-corner error-page-corner--tr"></span>
                        <span class="error-page-corner error-page-corner--bl"></span>
                        <span class="error-page-corner error-page-corner--br"></span>

                        <div class="error-page-illustration">
                            @yield('illustration')
                        </div>

                        <div class="error-page-titleblock">
                            <span class="error-page-titleblock-cell">
                                <span class="error-page-titleblock-label">Project</span>{{ $siteName }}
                            </span>
                            <span class="error-page-titleblock-cell error-page-titleblock-cell--accent">
                                <span class="error-page-titleblock-label">Drawing</span>E-{{ $statusCode }}
                            </span>
                            <span class="error-page-titleblock-cell">
                                <span class="error-page-titleblock-label">Sheet</span>@yield('sheet', $pageLabel)
                            </span>
                            <span class="error-page-titleblock-cell">
                                <span class="error-page-titleblock-label">Scale</span>1 : 100
                            </span>
                        </div>
                    </div>
                </div>
            </main>

            <footer class="error-page-footer">
                <p>&copy; {{ date('Y') }} {{ $siteName }}. {{ config('site.tagline') }}</p>
                <p class="error-page-footer-code">Ref. E-{{ $statusCode }}</p>
            </footer>
        </div>
    </body>
</html>
