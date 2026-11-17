# Performance Fix Report — Foundrio

**Date:** 12 November 2026  
**Scope:** slow navigation and page loading across the public site, sign-in, Admin Panel and Employee Panel.

## Result

| Area | Before | After | Faster |
|---|---|---|---|
| Public pages (`/`, `/projects`, `/team`) | 337–398 ms | 62–96 ms | ~4–5× |
| Sign-in page (`/admin/login`) | 327 ms | 79 ms | ~4× |
| Admin pages (dashboard, employees, tasks, reports, activity) | 356–428 ms | 66–127 ms | ~3.5–5× |
| Employee pages (dashboard, tasks, profile) | 370–379 ms | 64–90 ms | ~4–5× |

Server response time (time to first byte) for each page, averaged over 3 requests after a warm-up, on `php artisan serve` with a scratch copy of the database. Static files (CSS/JS) were already fast: 2–3 ms.

## Bottlenecks found

1. **PHP OPcache was turned off (main cause).** `php artisan serve` runs on PHP's command-line build, and `C:\php-8.4.21\php.ini` did not load OPcache. Without it, PHP recompiles the whole framework on every click, which cost about **300 ms per page**. The project's own code only takes about 5–80 ms per page.
2. **Duplicate database query on every staff page.** The sidebar (notification badge) and the top bar (bell) each counted the user's unread notifications separately: 2 identical queries per page, 3 on the admin dashboard.

Checked and found **not** to be a problem:

- No N+1 queries. Pages run 4–20 queries in total.
- The database host is `127.0.0.1`, so there's no Windows `localhost` delay.
- No debug toolbar or profiler package is installed.
- Fonts are self-hosted from the Vite build, preloaded, and use `font-display: swap`. There are no external font requests.
- CSS and JS come from the production Vite build.
- The auth throttle middleware only touches the cache on specific POST/PUT routes.

## Changes made

| File | Change |
|---|---|
| `C:\php-8.4.21\php.ini` (outside the project; approved by the owner) | Appended one marked block that enables OPcache: `zend_extension=opcache`, `opcache.enable=1`, `opcache.enable_cli=1`, `opcache.validate_timestamps=1`, `opcache.revalidate_freq=0`, `opcache.memory_consumption=128`, `opcache.max_accelerated_files=20000`. Code edits still take effect immediately. Backup: `C:\php-8.4.21\php.ini.bak-2026-11-12`. To undo, delete the block. |
| `resources/views/layouts/workspace.blade.php` | Counts unread notifications once and passes the number to the sidebar and the top bar. |
| `app/View/Components/Workspace/Sidebar.php` | Accepts the count from the layout; still counts it itself if used without one. |
| `app/View/Components/Workspace/Topbar.php` | Same as the sidebar. |

No change to appearance, routes, controller behaviour, permissions, the database structure or records, the login system, the Proxy pattern (failed-attempt limit and lockout) or the Adapter pattern (6-digit codes).

> Note: the request mentions "10 failed login attempts". The code's limit is `AuthenticationProxy::MAX_FAILED_ATTEMPTS = 5` with a 15-minute lockout, and the tests assert 5. It was left unchanged.

## Left unchanged (and why)

- **`php artisan config:cache`:** the test suite would then read the cached MySQL settings instead of the in-memory test database. The safety check in `tests/TestCase.php` would refuse to run, and the safeguard against wiping the dev database depends on not caching config.
- **`php artisan route:cache`:** small gain, but every route change would then need a re-cache during development.
- **`composer dump-autoload -o`** (optimized class map): this was attempted, but Composer stopped at an interactive plugin-trust prompt that would have edited `composer.json`, so it was cancelled with nothing changed. It's optional; you can run it yourself and answer the prompt.
- **Remaining duplicate counts on the admin dashboard and the notifications page** (the page's own unread totals): about 1 ms each. Removing them would mean changing controller data, which isn't worth the risk.
- **`Cache-Control: no-store` on signed-in pages:** this is a deliberate security setting (`SecurityHeaders`), so the browser's back/forward cache doesn't apply to staff pages.
- **`php artisan serve` handles one request at a time** on Windows. That's a limit of the development server; static files are fast, so it isn't noticeable now.

## How to get the speed-up

**Restart the development server.** Stop `php artisan serve` (or `composer run dev`) and start it again, so it loads the new `php.ini`. Pages should then respond in about 60–130 ms instead of 330–430 ms.

## Verification

- **Automated tests:** `php artisan test --compact` gives **683 passed, 0 failed** (2,690+ assertions).
- **Browser checks** (headless Chrome, scratch database):
  - Public pages: `/`, `/projects`, `/team`, `/contact` and `/start-a-project` load (200). `/login` forwards to `/admin/login`.
  - Employee: sign-in, dashboard, task list, posting a work update, status change, profile save and logout all work (13/13 checks). Admin URLs are refused (403).
  - Admin: the super admin signs in through the real form, and all 26 admin pages load with no layout problems or console errors.
- **Query count** after the change: one query fewer on every staff page (e.g. Employees 8 → 7, Profile 4 → 3, admin dashboard 20 → 19).
