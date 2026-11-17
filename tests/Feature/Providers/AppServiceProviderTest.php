<?php

/*
 * Tests for App\Providers\AppServiceProvider: the application-wide set-up it
 * registers at start-up: how ids in addresses are looked up, the named
 * permission gates, and the request rate limits.
 *
 * Run: php artisan test tests/Feature/Providers/AppServiceProviderTest.php
 */

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

/**
 * The limits a named rate limiter applies to a request from the given IP,
 * signed in as the given user (or a guest).
 *
 * @return list<Limit>
 */
function limitsFor(string $limiter, ?User $user = null, string $ip = '203.0.113.9'): array
{
    $request = Request::create('/', 'POST', server: ['REMOTE_ADDR' => $ip]);
    $request->setUserResolver(fn (): ?User => $user);

    $limits = RateLimiter::limiter($limiter)($request);

    // A limiter returns either one Limit or a list of them.
    return $limits instanceof Limit ? [$limits] : array_values($limits);
}

describe('AppServiceProvider::configureRouteBindings (private)', function () {
    // Expected: an address with letters instead of an id (/admin/tasks/abc) is "404 Not Found".
    it('only accepts numeric ids in addresses', function () {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/admin/tasks/abc')
            ->assertNotFound();
    });

    // Expected: an administrator's id on an employee page, and a contact message on an inquiry page, are both "404 Not Found".
    it('only finds the kind of record each page is for', function () {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->get(route('admin.employees.show', User::factory()->admin()->create()))->assertNotFound();
        $this->actingAs($superAdmin)->get(route('admin.inquiries.show', Inquiry::factory()->contactMessage()->create()))->assertNotFound();
    });
});

describe('AppServiceProvider::configureGates (private)', function () {
    // Expected: the admin panel opens for active administrators only; the employee panel for active employees only.
    it('opens each panel to active accounts of the right role', function () {
        $admin = User::factory()->admin()->create();
        $inactiveAdmin = User::factory()->admin()->inactive()->create();
        $employee = User::factory()->employee()->create();

        expect(Gate::forUser($admin)->allows('access-admin-panel'))->toBeTrue()
            ->and(Gate::forUser($inactiveAdmin)->allows('access-admin-panel'))->toBeFalse()
            ->and(Gate::forUser($employee)->allows('access-admin-panel'))->toBeFalse()
            ->and(Gate::forUser($employee)->allows('access-employee-panel'))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('access-employee-panel'))->toBeFalse();
    });

    // Expected: company finances and the audit log are for the super administrator only; reports and website content for both administrator roles.
    it('keeps finances and the audit log for the super administrator', function () {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();

        expect(Gate::forUser($superAdmin)->allows('view-company-finances'))->toBeTrue()
            ->and(Gate::forUser($superAdmin)->allows('view-audit-log'))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('view-company-finances'))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('view-audit-log'))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('view-reports'))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('manage-website-content'))->toBeTrue()
            ->and(Gate::forUser(User::factory()->employee()->create())->allows('view-reports'))->toBeFalse();
    });
});

describe('AppServiceProvider::configureRateLimiting (private)', function () {
    // Expected: the public inquiry form allows 3 a minute and 10 an hour, counted per IP address.
    it('limits the public inquiry form per IP address', function () {
        [$perMinute, $perHour] = limitsFor('inquiries', ip: '198.51.100.4');

        expect([$perMinute->maxAttempts, $perMinute->decaySeconds])->toBe([3, 60])
            ->and([$perHour->maxAttempts, $perHour->decaySeconds])->toBe([10, 3600])
            ->and($perMinute->key)->toContain('198.51.100.4');
    });

    // Expected: API calls (60), uploads (20) and comments (15) per minute are counted per user when signed in, per IP otherwise.
    it('counts API calls, uploads and comments per signed-in user', function () {
        $user = User::factory()->employee()->create();

        expect(limitsFor('api', $user)[0]->maxAttempts)->toBe(60)
            ->and(limitsFor('uploads', $user)[0]->maxAttempts)->toBe(20)
            ->and(limitsFor('comments', $user)[0]->maxAttempts)->toBe(15)
            ->and(limitsFor('uploads', $user)[0]->key)->toBe('uploads|'.$user->id)
            ->and(limitsFor('uploads', ip: '198.51.100.4')[0]->key)->toBe('uploads|198.51.100.4');
    });
});
